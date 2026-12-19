<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$masters = [];
$errorMessage = null;

try {
    $pdo = createDatabaseConnection();
    $masters = fetchAllMasters($pdo);
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка загрузки данных: ' . $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мастера парикмахерской</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Мастера парикмахерской</h1>

    <?php if ($errorMessage !== null): ?>
        <div class="alert-error"><?= escapeHtml($errorMessage) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ФИО</th>
                <th>Специализация</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($masters === []): ?>
                <tr>
                    <td class="empty-state" colspan="4">Мастера не найдены.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($masters as $master): ?>
                    <?php $isActive = $master['status'] === 'работает'; ?>
                    <tr>
                        <td><?= escapeHtml((string) $master['name']) ?></td>
                        <td><?= escapeHtml((string) $master['specialization']) ?></td>
                        <td>
                            <span class="status-badge <?= $isActive ? 'status-active' : 'status-fired' ?>">
                                <?= escapeHtml((string) $master['status']) ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a class="btn" href="master_form.php?id=<?= escapeHtml((string) $master['id']) ?>">Редактировать</a>
                            <a class="btn btn-danger" href="master_delete.php?id=<?= escapeHtml((string) $master['id']) ?>">Удалить</a>
                            <a class="btn" href="schedules.php?master_id=<?= escapeHtml((string) $master['id']) ?>">График</a>
                            <a class="btn" href="completed_works.php?master_id=<?= escapeHtml((string) $master['id']) ?>">Выполненные работы</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="bottom-actions">
        <a class="btn btn-primary" href="master_form.php">Добавить</a>
        <a class="btn" href="appointment_form.php">Предварительная запись</a>
    </div>
</body>
</html>
