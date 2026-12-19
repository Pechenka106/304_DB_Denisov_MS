<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    $pdo = createDatabaseConnection();
    $action = trim((string) ($_GET['action'] ?? ''));

    if ($action === 'masters') {
        $serviceId = parsePositiveInt($_GET['service_id'] ?? null);
        if ($serviceId === null) {
            print json_encode(['masters' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $service = findServiceById($pdo, $serviceId);
        if ($service === null) {
            http_response_code(404);
            print json_encode(['error' => 'Услуга не найдена.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $masters = fetchCompatibleActiveMasters($pdo, (string) $service['gender']);
        print json_encode(['masters' => $masters], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'slots') {
        $serviceId = parsePositiveInt($_GET['service_id'] ?? null);
        $masterId = parsePositiveInt($_GET['master_id'] ?? null);

        if ($serviceId === null || $masterId === null) {
            print json_encode(['slotsByDate' => new stdClass()], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $service = findServiceById($pdo, $serviceId);
        $master = findMasterById($pdo, $masterId);
        if ($service === null || $master === null || $master['status'] !== 'работает') {
            http_response_code(404);
            print json_encode(['error' => 'Услуга или активный мастер не найдены.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $slotsByDate = fetchAvailableSlotsByMaster($pdo, $masterId, (int) $service['duration_minutes']);
        print json_encode(['slotsByDate' => $slotsByDate === [] ? new stdClass() : $slotsByDate], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    print json_encode(['error' => 'Неизвестное действие.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);
    print json_encode(['error' => 'Ошибка сервера: ' . $exception->getMessage()], JSON_UNESCAPED_UNICODE);
}
