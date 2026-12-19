<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$isEdit = $masterId !== null;
$errors = [];

$formData = [
    'name' => '',
    'phone' => '',
    'specialization' => 'мужской',
    'commission_rate' => '40',
    'hire_date' => date('Y-m-d'),
    'fire_date' => '',
    'status' => 'работает',
];

if ($isEdit) {
    $existing = findMasterById($pdo, $masterId);
    if ($existing === null) {
        http_response_code(404);
        $errors[] = 'Мастер не найден.';
    } else {
        $formData = [
            'name' => (string) $existing['name'],
            'phone' => (string) $existing['phone'],
            'specialization' => (string) $existing['specialization'],
            'commission_rate' => (string) $existing['commission_rate'],
            'hire_date' => (string) $existing['hire_date'],
            'fire_date' => (string) ($existing['fire_date'] ?? ''),
            'status' => (string) $existing['status'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    $formData = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'specialization' => trim((string) ($_POST['specialization'] ?? '')),
        'commission_rate' => trim((string) ($_POST['commission_rate'] ?? '')),
        'hire_date' => trim((string) ($_POST['hire_date'] ?? '')),
        'fire_date' => trim((string) ($_POST['fire_date'] ?? '')),
        'status' => trim((string) ($_POST['status'] ?? '')),
    ];

    if ($formData['name'] === '') {
        $errors[] = 'Укажите ФИО мастера.';
    }

    if ($formData['phone'] === '') {
        $errors[] = 'Укажите телефон мастера.';
    } elseif (isMasterPhoneTaken($pdo, $formData['phone'], $masterId)) {
        $errors[] = 'Мастер с таким номером телефона уже существует.';
    }

    if (!in_array($formData['specialization'], ALLOWED_SPECIALIZATIONS, true)) {
        $errors[] = 'Выберите корректную специализацию.';
    }

    if (!is_numeric($formData['commission_rate'])) {
        $errors[] = 'Процент от выручки должен быть числом.';
    } else {
        $rate = (float) $formData['commission_rate'];
        if ($rate <= 0 || $rate > 100) {
            $errors[] = 'Процент от выручки должен быть больше 0 и не больше 100.';
        }
    }

    if (!isValidDate($formData['hire_date'])) {
        $errors[] = 'Укажите корректную дату приёма (ГГГГ-ММ-ДД).';
    }

    if (!in_array($formData['status'], ALLOWED_MASTER_STATUSES, true)) {
        $errors[] = 'Выберите корректный статус.';
    }

    $fireDateValue = null;
    if ($formData['status'] === 'уволен') {
        $fireDateCandidate = $formData['fire_date'] !== '' ? $formData['fire_date'] : date('Y-m-d');
        if (!isValidDate($fireDateCandidate)) {
            $errors[] = 'Укажите корректную дату увольнения (ГГГГ-ММ-ДД).';
        } elseif (isValidDate($formData['hire_date']) && $fireDateCandidate < $formData['hire_date']) {
            $errors[] = 'Дата увольнения не может быть раньше даты приёма.';
        } else {
            $fireDateValue = $fireDateCandidate;
        }
    } elseif ($formData['fire_date'] !== '') {
        if (!isValidDate($formData['fire_date'])) {
            $errors[] = 'Укажите корректную дату увольнения (ГГГГ-ММ-ДД).';
        } else {
            $fireDateValue = $formData['fire_date'];
        }
    }

    if ($errors === []) {
        $payload = [
            'name' => $formData['name'],
            'phone' => $formData['phone'],
            'specialization' => $formData['specialization'],
            'commission_rate' => (float) $formData['commission_rate'],
            'hire_date' => $formData['hire_date'],
            'fire_date' => $fireDateValue,
            'status' => $formData['status'],
        ];

        if ($isEdit) {
            updateMaster($pdo, $masterId, $payload);
        } else {
            createMaster($pdo, $payload);
        }

        redirectTo('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Редактирование мастера' : 'Добавление мастера' ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <a class="btn" href="index.php">← Назад к списку мастеров</a>
    </div>

    <h1><?= $isEdit ? 'Редактирование данных мастера' : 'Добавление нового мастера' ?></h1>

    <?php if ($errors !== []): ?>
        <div class="alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escapeHtml($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$isEdit || findMasterById($pdo, $masterId) !== null): ?>
        <form class="card" method="post" action="">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= escapeHtml((string) $masterId) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">ФИО (Фамилия Имя) *</label>
                <input type="text" id="name" name="name" required value="<?= escapeHtml($formData['name']) ?>">
            </div>

            <div class="form-group">
                <label for="phone">Телефон *</label>
                <input type="text" id="phone" name="phone" required placeholder="+79270000000" value="<?= escapeHtml($formData['phone']) ?>">
            </div>

            <div class="form-group">
                <label for="specialization">Специализация *</label>
                <select id="specialization" name="specialization" required>
                    <?php foreach (ALLOWED_SPECIALIZATIONS as $spec): ?>
                        <option value="<?= escapeHtml($spec) ?>"<?= $formData['specialization'] === $spec ? ' selected' : '' ?>>
                            <?= escapeHtml($spec) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="commission_rate">Процент от выручки (1–100) *</label>
                <input type="number" id="commission_rate" name="commission_rate" step="0.1" min="0.1" max="100" required value="<?= escapeHtml($formData['commission_rate']) ?>">
            </div>

            <div class="form-group">
                <label for="hire_date">Дата приёма *</label>
                <input type="date" id="hire_date" name="hire_date" required value="<?= escapeHtml($formData['hire_date']) ?>">
            </div>

            <div class="form-group">
                <label for="status">Статус *</label>
                <select id="status" name="status" required>
                    <?php foreach (ALLOWED_MASTER_STATUSES as $statusOption): ?>
                        <option value="<?= escapeHtml($statusOption) ?>"<?= $formData['status'] === $statusOption ? ' selected' : '' ?>>
                            <?= escapeHtml($statusOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="fire_date">Дата увольнения (для статуса «уволен»)</label>
                <input type="date" id="fire_date" name="fire_date" value="<?= escapeHtml($formData['fire_date']) ?>">
            </div>

            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить мастера' ?></button>
            <a class="btn" href="index.php">Отмена</a>
        </form>
    <?php endif; ?>
</body>
</html>
