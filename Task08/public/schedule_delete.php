<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['master_id'] ?? $_POST['master_id'] ?? null);
$scheduleId = parsePositiveInt($_GET['id'] ?? $_POST['id'] ?? null);

$master = $masterId !== null ? findMasterById($pdo, $masterId) : null;
$schedule = ($master !== null && $scheduleId !== null) ? findScheduleById($pdo, $scheduleId, $masterId) : null;
$errorMessage = null;

if ($master === null || $schedule === null) {
    http_response_code(404);
    $errorMessage = 'Запись графика не найдена.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteSchedule($pdo, $scheduleId, $masterId);
    redirectTo('schedules.php?master_id=' . $masterId);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Удаление смены</title>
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

    <h1>Удаление смены</h1>

    <?php if ($errorMessage !== null): ?>
        <div class="alert-error"><?= escapeHtml($errorMessage) ?></div>
    <?php elseif ($master !== null && $schedule !== null): ?>
        <div class="card">
            <p>
                Удалить смену мастера <strong><?= escapeHtml((string) $master['name']) ?></strong>
                на <strong><?= escapeHtml((string) $schedule['work_date']) ?></strong>
                (<?= escapeHtml((string) $schedule['start_time']) ?>–<?= escapeHtml((string) $schedule['end_time']) ?>)?
            </p>
            <form method="post" action="">
                <input type="hidden" name="master_id" value="<?= escapeHtml((string) $masterId) ?>">
                <input type="hidden" name="id" value="<?= escapeHtml((string) $scheduleId) ?>">
                <button class="btn btn-danger" type="submit">Подтвердить удаление</button>
                <a class="btn" href="schedules.php?master_id=<?= escapeHtml((string) $masterId) ?>">Отмена</a>
            </form>
        </div>
    <?php endif; ?>
</body>
</html>
