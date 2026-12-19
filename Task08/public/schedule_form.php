<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['master_id'] ?? $_POST['master_id'] ?? null);
$scheduleId = parsePositiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$isEdit = $scheduleId !== null;

$master = $masterId !== null ? findMasterById($pdo, $masterId) : null;
$errors = [];

$formData = [
    'work_date' => date('Y-m-d'),
    'start_time' => '09:00',
    'end_time' => '18:00',
];

if ($master === null) {
    http_response_code(404);
    $errors[] = 'Мастер не найден.';
} elseif ($isEdit) {
    $existing = findScheduleById($pdo, $scheduleId, $masterId);
    if ($existing === null) {
        http_response_code(404);
        $errors[] = 'Запись графика не найдена.';
    } else {
        $formData = [
            'work_date' => (string) $existing['work_date'],
            'start_time' => (string) $existing['start_time'],
            'end_time' => (string) $existing['end_time'],
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    $formData = [
        'work_date' => trim((string) ($_POST['work_date'] ?? '')),
        'start_time' => trim((string) ($_POST['start_time'] ?? '')),
        'end_time' => trim((string) ($_POST['end_time'] ?? '')),
    ];

    if (!isValidDate($formData['work_date'])) {
        $errors[] = 'Укажите корректную дату работы (ГГГГ-ММ-ДД).';
    } elseif (isScheduleDateTaken($pdo, $masterId, $formData['work_date'], $scheduleId)) {
        $errors[] = 'У данного мастера уже есть смена на выбранную дату.';
    }

    if (!isValidTime($formData['start_time'])) {
        $errors[] = 'Укажите корректное время начала (ЧЧ:ММ).';
    }

    if (!isValidTime($formData['end_time'])) {
        $errors[] = 'Укажите корректное время окончания (ЧЧ:ММ).';
    }

    if (
        isValidTime($formData['start_time'])
        && isValidTime($formData['end_time'])
        && timeToMinutes($formData['end_time']) <= timeToMinutes($formData['start_time'])
    ) {
        $errors[] = 'Время окончания должно быть позже времени начала.';
    }

    if ($errors === []) {
        if ($isEdit) {
            updateSchedule($pdo, $scheduleId, $masterId, $formData['work_date'], $formData['start_time'], $formData['end_time']);
        } else {
            createSchedule($pdo, $masterId, $formData['work_date'], $formData['start_time'], $formData['end_time']);
        }

        redirectTo('schedules.php?master_id=' . $masterId);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Редактирование смены' : 'Добавление смены' ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <?php if ($master !== null): ?>
            <a class="btn" href="schedules.php?master_id=<?= escapeHtml((string) $masterId) ?>">← Назад к графику мастера</a>
        <?php else: ?>
            <a class="btn" href="index.php">← Назад к списку мастеров</a>
        <?php endif; ?>
    </div>

    <h1><?= $isEdit ? 'Редактирование смены' : 'Добавление смены' ?><?= $master !== null ? ': ' . escapeHtml((string) $master['name']) : '' ?></h1>

    <?php if ($errors !== []): ?>
        <div class="alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escapeHtml($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($master !== null && (!$isEdit || findScheduleById($pdo, $scheduleId, $masterId) !== null)): ?>
        <form class="card" method="post" action="">
            <input type="hidden" name="master_id" value="<?= escapeHtml((string) $masterId) ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= escapeHtml((string) $scheduleId) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="work_date">Дата работы *</label>
                <input type="date" id="work_date" name="work_date" required value="<?= escapeHtml($formData['work_date']) ?>">
            </div>

            <div class="form-group">
                <label for="start_time">Время начала *</label>
                <input type="time" id="start_time" name="start_time" required value="<?= escapeHtml($formData['start_time']) ?>">
            </div>

            <div class="form-group">
                <label for="end_time">Время окончания *</label>
                <input type="time" id="end_time" name="end_time" required value="<?= escapeHtml($formData['end_time']) ?>">
            </div>

            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить смену' ?></button>
            <a class="btn" href="schedules.php?master_id=<?= escapeHtml((string) $masterId) ?>">Отмена</a>
        </form>
    <?php endif; ?>
</body>
</html>
