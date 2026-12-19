<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['master_id'] ?? null);
$master = $masterId !== null ? findMasterById($pdo, $masterId) : null;
$works = [];

if ($master === null) {
    http_response_code(404);
} else {
    $works = fetchMasterCompletedWorks($pdo, $masterId);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выполненные работы мастера</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <a class="btn" href="index.php">← Назад к списку мастеров</a>
    </div>

    <?php if ($master === null): ?>
        <h1>Выполненные работы</h1>
        <div class="alert-error">Мастер не найден.</div>
    <?php else: ?>
        <h1>Выполненные работы: <?= escapeHtml((string) $master['name']) ?></h1>

        <table>
            <thead>
                <tr>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($works === []): ?>
                    <tr>
                        <td class="empty-state" colspan="3">Выполненных работ не найдено.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($works as $work): ?>
                        <tr>
                            <td><?= escapeHtml((string) $work['work_date']) ?></td>
                            <td><?= escapeHtml((string) $work['service_name']) ?></td>
                            <td class="numeric"><?= escapeHtml(formatPrice($work['price'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
