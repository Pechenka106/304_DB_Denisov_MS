<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$masterId = parsePositiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$master = $masterId !== null ? findMasterById($pdo, $masterId) : null;
$errorMessage = null;

if ($master === null) {
    http_response_code(404);
    $errorMessage = 'Мастер не найден.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    deleteMasterCascade($pdo, $masterId);
    redirectTo('index.php');
}

$dependencies = $master !== null ? countMasterDependencies($pdo, $masterId) : null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Удаление мастера</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <a class="btn" href="index.php">← Назад к списку мастеров</a>
    </div>

    <h1>Удаление мастера</h1>

    <?php if ($errorMessage !== null): ?>
        <div class="alert-error"><?= escapeHtml($errorMessage) ?></div>
    <?php elseif ($master !== null && $dependencies !== null): ?>
        <div class="card">
            <p>
                Вы действительно хотите удалить мастера
                <strong><?= escapeHtml((string) $master['name']) ?></strong>
                (<?= escapeHtml((string) $master['specialization']) ?>)?
            </p>
            <p>Вместе с мастером будут безвозвратно удалены все связанные записи:</p>
            <ul>
                <li>Записей в графике работы: <?= escapeHtml((string) $dependencies['schedules']) ?></li>
                <li>Предварительных записей клиентов: <?= escapeHtml((string) $dependencies['appointments']) ?></li>
                <li>Выполненных работ: <?= escapeHtml((string) $dependencies['completed_works']) ?></li>
            </ul>

            <form method="post" action="">
                <input type="hidden" name="id" value="<?= escapeHtml((string) $masterId) ?>">
                <button class="btn btn-danger" type="submit">Подтвердить удаление</button>
                <a class="btn" href="index.php">Отмена</a>
            </form>
        </div>
    <?php endif; ?>
</body>
</html>
