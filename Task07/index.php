<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$activeMasters = [];
$services = [];
$selectedMasterId = null;
$errorMessage = null;

try {
    $pdo = createDatabaseConnection();
    $activeMasters = fetchActiveMasters($pdo);

    $rawMasterId = isset($_GET['master_id']) && is_string($_GET['master_id']) ? $_GET['master_id'] : '';
    $validation = validateMasterIdInput($rawMasterId, $activeMasters);

    if (!$validation['valid']) {
        $errorMessage = 'Выбран некорректный номер мастера.';
    } else {
        $selectedMasterId = $validation['masterId'];
        $services = fetchCompletedServices($pdo, $selectedMasterId);
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка при работе с базой данных: ' . $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Услуги мастеров парикмахерской</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            margin: 32px auto;
            max-width: 960px;
            padding: 0 16px;
            color: #1f2937;
            background-color: #f9fafb;
        }
        h1 {
            font-size: 1.5rem;
            margin-bottom: 20px;
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px;
            padding: 14px 16px;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
        }
        .filter-form label {
            font-weight: 600;
        }
        .filter-form select {
            padding: 6px 12px;
            font-size: 0.95rem;
            border: 1px solid #9ca3af;
            border-radius: 4px;
            background-color: #ffffff;
        }
        .error-message {
            padding: 12px 16px;
            margin-bottom: 16px;
            color: #991b1b;
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #ffffff;
        }
        th,
        td {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            font-weight: 600;
        }
        td.numeric {
            text-align: right;
        }
        .empty-state {
            text-align: center;
            color: #6b7280;
            padding: 20px;
        }
    </style>
</head>
<body>
    <h1>Список услуг, оказанных мастерами парикмахерской</h1>

    <form class="filter-form" method="get" action="">
        <label for="master_id">Номер мастера:</label>
        <select name="master_id" id="master_id" onchange="this.form.submit()">
            <option value="">Все мастера</option>
            <?php foreach ($activeMasters as $id => $name): ?>
                <option value="<?= $escape((string) $id) ?>"<?= $selectedMasterId === $id ? ' selected' : '' ?>>
                    <?= $escape($id . ' — ' . $name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($errorMessage !== null): ?>
        <div class="error-message"><?= $escape($errorMessage) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Номер мастера</th>
                <th>ФИО</th>
                <th>Дата работы</th>
                <th>Услуга</th>
                <th>Стоимость</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($services === []): ?>
                <tr>
                    <td class="empty-state" colspan="5">Оказанных услуг не найдено.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td class="numeric"><?= $escape((string) $service['master_id']) ?></td>
                        <td><?= $escape((string) $service['master_name']) ?></td>
                        <td><?= $escape((string) $service['work_date']) ?></td>
                        <td><?= $escape((string) $service['service_name']) ?></td>
                        <td class="numeric"><?= $escape(formatServicePrice($service['price'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
