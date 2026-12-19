<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['master_id'] ?? null);
$master = $masterId !== null ? findMasterById($pdo, $masterId) : null;
$schedules = [];

if ($master === null) {
    http_response_code(404);
} else {
    $schedules = fetchMasterSchedules($pdo, $masterId);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>График работы мастера</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <a class="btn" href="index.php">← Назад к списку мастеров</a>
    </div>

    <?php if ($master === null): ?>
        <h1>График работы мастера</h1>
        <div class="alert-error">Мастер не найден.</div>
    <?php else: ?>
        <h1>График работы: <?= escapeHtml((string) $master['name']) ?></h1>

        <table>
            <thead>
                <tr>
                    <th>Дата работы</th>
                    <th>Начало смены</th>
                    <th>Окончание смены</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($schedules === []): ?>
                    <tr>
                        <td class="empty-state" colspan="4">Записей в графике нет.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td><?= escapeHtml((string) $schedule['work_date']) ?></td>
                            <td><?= escapeHtml((string) $schedule['start_time']) ?></td>
                            <td><?= escapeHtml((string) $schedule['end_time']) ?></td>
                            <td class="actions-cell">
                                <a class="btn" href="schedule_form.php?master_id=<?= escapeHtml((string) $masterId) ?>&amp;id=<?= escapeHtml((string) $schedule['id']) ?>">Редактировать</a>
                                <a class="btn btn-danger" href="schedule_delete.php?master_id=<?= escapeHtml((string) $masterId) ?>&amp;id=<?= escapeHtml((string) $schedule['id']) ?>">Удалить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="bottom-actions">
            <a class="btn btn-primary" href="schedule_form.php?master_id=<?= escapeHtml((string) $masterId) ?>">Добавить смену</a>
        </div>
    <?php endif; ?>
</body>
</html>
