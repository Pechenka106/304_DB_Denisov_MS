<?php

declare(strict_types=1);

const DATABASE_PATH = __DIR__ . '/../data/haircut.db';
const ALLOWED_SPECIALIZATIONS = ['мужской', 'женский', 'универсал'];
const ALLOWED_MASTER_STATUSES = ['работает', 'уволен'];
const ALLOWED_CLIENT_GENDERS = ['мужской', 'женский'];
const APPOINTMENT_SLOT_STEP_MINUTES = 30;

/**
 * Opens a PDO connection to the SQLite database with foreign keys enabled.
 */
function createDatabaseConnection(string $databasePath = DATABASE_PATH): PDO
{
    if (!is_file($databasePath)) {
        throw new RuntimeException('Файл базы данных не найден: ' . $databasePath);
    }

    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

/**
 * Escapes text for safe HTML output.
 */
function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sends a Location header and exits.
 */
function redirectTo(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/**
 * Formats price consistently.
 */
function formatPrice(float|int|string $price): string
{
    return number_format((float) $price, 2, '.', '');
}

/**
 * Validates YYYY-MM-DD calendar date.
 */
function isValidDate(string $date): bool
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
        return false;
    }

    $parts = explode('-', $date);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

/**
 * Validates HH:MM 24-hour time string.
 */
function isValidTime(string $time): bool
{
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
}

/**
 * Converts HH:MM to total minutes since midnight.
 */
function timeToMinutes(string $time): int
{
    [$hours, $minutes] = explode(':', $time);
    return ((int) $hours * 60) + (int) $minutes;
}

/**
 * Converts minutes since midnight to HH:MM.
 */
function minutesToTime(int $totalMinutes): string
{
    $hours = intdiv($totalMinutes, 60);
    $minutes = $totalMinutes % 60;
    return sprintf('%02d:%02d', $hours, $minutes);
}

/**
 * Parses positive integer ID from request input.
 */
function parsePositiveInt(mixed $value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }

    $trimmed = trim((string) $value);
    if (preg_match('/^[1-9]\d*$/', $trimmed) !== 1) {
        return null;
    }

    return (int) $trimmed;
}

/* -------------------------------------------------------------------------- */
/* Masters                                                                    */
/* -------------------------------------------------------------------------- */

/**
 * Returns all masters (active and dismissed) sorted by surname/name.
 *
 * @return list<array<string, mixed>>
 */
function fetchAllMasters(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, phone, specialization, commission_rate, hire_date, fire_date, status
         FROM masters
         ORDER BY name ASC, id ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Finds a single master by ID.
 *
 * @return array<string, mixed>|null
 */
function findMasterById(PDO $pdo, int $masterId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, phone, specialization, commission_rate, hire_date, fire_date, status
         FROM masters
         WHERE id = :id'
    );
    $stmt->bindValue(':id', $masterId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Checks whether a phone number is already used by another master.
 */
function isMasterPhoneTaken(PDO $pdo, string $phone, ?int $excludeMasterId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM masters WHERE phone = :phone';
    if ($excludeMasterId !== null) {
        $sql .= ' AND id != :exclude_id';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
    if ($excludeMasterId !== null) {
        $stmt->bindValue(':exclude_id', $excludeMasterId, PDO::PARAM_INT);
    }
    $stmt->execute();

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Inserts a new master and returns its ID.
 *
 * @param array{name: string, phone: string, specialization: string, commission_rate: float, hire_date: string, fire_date: ?string, status: string} $data
 */
function createMaster(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO masters (name, phone, specialization, commission_rate, hire_date, fire_date, status)
         VALUES (:name, :phone, :specialization, :commission_rate, :hire_date, :fire_date, :status)'
    );
    $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
    $stmt->bindValue(':phone', $data['phone'], PDO::PARAM_STR);
    $stmt->bindValue(':specialization', $data['specialization'], PDO::PARAM_STR);
    $stmt->bindValue(':commission_rate', $data['commission_rate']);
    $stmt->bindValue(':hire_date', $data['hire_date'], PDO::PARAM_STR);
    $stmt->bindValue(':fire_date', $data['fire_date'], $data['fire_date'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':status', $data['status'], PDO::PARAM_STR);
    $stmt->execute();

    return (int) $pdo->lastInsertId();
}

/**
 * Updates an existing master record.
 *
 * @param array{name: string, phone: string, specialization: string, commission_rate: float, hire_date: string, fire_date: ?string, status: string} $data
 */
function updateMaster(PDO $pdo, int $masterId, array $data): void
{
    $stmt = $pdo->prepare(
        'UPDATE masters
         SET name = :name,
             phone = :phone,
             specialization = :specialization,
             commission_rate = :commission_rate,
             hire_date = :hire_date,
             fire_date = :fire_date,
             status = :status
         WHERE id = :id'
    );
    $stmt->bindValue(':id', $masterId, PDO::PARAM_INT);
    $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
    $stmt->bindValue(':phone', $data['phone'], PDO::PARAM_STR);
    $stmt->bindValue(':specialization', $data['specialization'], PDO::PARAM_STR);
    $stmt->bindValue(':commission_rate', $data['commission_rate']);
    $stmt->bindValue(':hire_date', $data['hire_date'], PDO::PARAM_STR);
    $stmt->bindValue(':fire_date', $data['fire_date'], $data['fire_date'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':status', $data['status'], PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Counts related records for a master before physical deletion.
 *
 * @return array{schedules: int, appointments: int, completed_works: int}
 */
function countMasterDependencies(PDO $pdo, int $masterId): array
{
    $tables = ['schedules', 'appointments', 'completed_works'];
    $counts = [];

    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE master_id = :master_id");
        $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
        $stmt->execute();
        $counts[$table] = (int) $stmt->fetchColumn();
    }

    return $counts;
}

/**
 * Physically deletes a master and all dependent records in FK-safe order inside a transaction.
 */
function deleteMasterCascade(PDO $pdo, int $masterId): void
{
    $pdo->beginTransaction();

    try {
        $queries = [
            'DELETE FROM completed_works WHERE master_id = :master_id',
            'DELETE FROM appointment_services WHERE appointment_id IN (SELECT id FROM appointments WHERE master_id = :master_id)',
            'DELETE FROM appointments WHERE master_id = :master_id',
            'DELETE FROM schedules WHERE master_id = :master_id',
            'DELETE FROM masters WHERE id = :master_id',
        ];

        foreach ($queries as $sql) {
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
            $stmt->execute();
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/* -------------------------------------------------------------------------- */
/* Schedules                                                                  */
/* -------------------------------------------------------------------------- */

/**
 * Returns schedule entries for a specific master ordered by date and start time.
 *
 * @return list<array<string, mixed>>
 */
function fetchMasterSchedules(PDO $pdo, int $masterId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, master_id, work_date, start_time, end_time
         FROM schedules
         WHERE master_id = :master_id
         ORDER BY work_date ASC, start_time ASC'
    );
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Finds a schedule entry by ID and master ID.
 *
 * @return array<string, mixed>|null
 */
function findScheduleById(PDO $pdo, int $scheduleId, int $masterId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, master_id, work_date, start_time, end_time
         FROM schedules
         WHERE id = :id AND master_id = :master_id'
    );
    $stmt->bindValue(':id', $scheduleId, PDO::PARAM_INT);
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Checks whether a schedule entry already exists for the master on the given date.
 */
function isScheduleDateTaken(PDO $pdo, int $masterId, string $workDate, ?int $excludeScheduleId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM schedules WHERE master_id = :master_id AND work_date = :work_date';
    if ($excludeScheduleId !== null) {
        $sql .= ' AND id != :exclude_id';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->bindValue(':work_date', $workDate, PDO::PARAM_STR);
    if ($excludeScheduleId !== null) {
        $stmt->bindValue(':exclude_id', $excludeScheduleId, PDO::PARAM_INT);
    }
    $stmt->execute();

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Inserts a new schedule entry.
 */
function createSchedule(PDO $pdo, int $masterId, string $workDate, string $startTime, string $endTime): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO schedules (master_id, work_date, start_time, end_time)
         VALUES (:master_id, :work_date, :start_time, :end_time)'
    );
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->bindValue(':work_date', $workDate, PDO::PARAM_STR);
    $stmt->bindValue(':start_time', $startTime, PDO::PARAM_STR);
    $stmt->bindValue(':end_time', $endTime, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Updates an existing schedule entry.
 */
function updateSchedule(PDO $pdo, int $scheduleId, int $masterId, string $workDate, string $startTime, string $endTime): void
{
    $stmt = $pdo->prepare(
        'UPDATE schedules
         SET work_date = :work_date,
             start_time = :start_time,
             end_time = :end_time
         WHERE id = :id AND master_id = :master_id'
    );
    $stmt->bindValue(':id', $scheduleId, PDO::PARAM_INT);
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->bindValue(':work_date', $workDate, PDO::PARAM_STR);
    $stmt->bindValue(':start_time', $startTime, PDO::PARAM_STR);
    $stmt->bindValue(':end_time', $endTime, PDO::PARAM_STR);
    $stmt->execute();
}

/**
 * Deletes a schedule entry belonging to a master.
 */
function deleteSchedule(PDO $pdo, int $scheduleId, int $masterId): void
{
    $stmt = $pdo->prepare(
        'DELETE FROM schedules
         WHERE id = :id AND master_id = :master_id'
    );
    $stmt->bindValue(':id', $scheduleId, PDO::PARAM_INT);
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->execute();
}

/* -------------------------------------------------------------------------- */
/* Completed Works                                                            */
/* -------------------------------------------------------------------------- */

/**
 * Returns completed works for a specific master ordered by date.
 *
 * @return list<array<string, mixed>>
 */
function fetchMasterCompletedWorks(PDO $pdo, int $masterId): array
{
    $stmt = $pdo->prepare(
        'SELECT cw.work_date, s.name AS service_name, cw.price
         FROM completed_works cw
         INNER JOIN services s ON s.id = cw.service_id
         WHERE cw.master_id = :master_id
         ORDER BY cw.work_date ASC, cw.id ASC'
    );
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/* -------------------------------------------------------------------------- */
/* Appointments & Booking                                                     */
/* -------------------------------------------------------------------------- */

/**
 * Returns all services ordered by name.
 *
 * @return list<array<string, mixed>>
 */
function fetchAllServices(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, gender, duration_minutes, price
         FROM services
         ORDER BY name ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Finds a service by ID.
 *
 * @return array<string, mixed>|null
 */
function findServiceById(PDO $pdo, int $serviceId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, gender, duration_minutes, price
         FROM services
         WHERE id = :id'
    );
    $stmt->bindValue(':id', $serviceId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Returns active masters compatible with the service gender profile.
 *
 * @return list<array<string, mixed>>
 */
function fetchCompatibleActiveMasters(PDO $pdo, string $serviceGender): array
{
    if ($serviceGender === 'универсал') {
        $stmt = $pdo->prepare(
            'SELECT id, name, specialization
             FROM masters
             WHERE status = :status
             ORDER BY name ASC'
        );
        $stmt->bindValue(':status', 'работает', PDO::PARAM_STR);
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, name, specialization
             FROM masters
             WHERE status = :status
               AND specialization IN (:service_gender, :universal)
             ORDER BY name ASC'
        );
        $stmt->bindValue(':status', 'работает', PDO::PARAM_STR);
        $stmt->bindValue(':service_gender', $serviceGender, PDO::PARAM_STR);
        $stmt->bindValue(':universal', 'универсал', PDO::PARAM_STR);
    }

    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Computes available 30-minute start slots grouped by work_date for a master and service duration.
 *
 * @return array<string, list<string>>
 */
function fetchAvailableSlotsByMaster(PDO $pdo, int $masterId, int $serviceDurationMinutes): array
{
    $schedules = fetchMasterSchedules($pdo, $masterId);
    if ($schedules === []) {
        return [];
    }

    $stmt = $pdo->prepare(
        'SELECT
             a.appointment_date,
             a.start_time,
             COALESCE(SUM(s.duration_minutes), :default_duration) AS total_duration
         FROM appointments a
         LEFT JOIN appointment_services aps ON aps.appointment_id = a.id
         LEFT JOIN services s ON s.id = aps.service_id
         WHERE a.master_id = :master_id
           AND a.status = :status
         GROUP BY a.id'
    );
    $stmt->bindValue(':default_duration', APPOINTMENT_SLOT_STEP_MINUTES, PDO::PARAM_INT);
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $stmt->bindValue(':status', 'запланировано', PDO::PARAM_STR);
    $stmt->execute();

    $busyByDate = [];
    foreach ($stmt->fetchAll() as $row) {
        $date = (string) $row['appointment_date'];
        $start = timeToMinutes((string) $row['start_time']);
        $end = $start + (int) $row['total_duration'];
        $busyByDate[$date][] = ['start' => $start, 'end' => $end];
    }

    $availableByDate = [];
    foreach ($schedules as $schedule) {
        $date = (string) $schedule['work_date'];
        $windowStart = timeToMinutes((string) $schedule['start_time']);
        $windowEnd = timeToMinutes((string) $schedule['end_time']);
        $busyIntervals = $busyByDate[$date] ?? [];
        $slots = [];

        for ($slotStart = $windowStart; $slotStart + $serviceDurationMinutes <= $windowEnd; $slotStart += APPOINTMENT_SLOT_STEP_MINUTES) {
            $slotEnd = $slotStart + $serviceDurationMinutes;
            $hasOverlap = false;

            foreach ($busyIntervals as $busy) {
                if ($slotStart < $busy['end'] && $slotEnd > $busy['start']) {
                    $hasOverlap = true;
                    break;
                }
            }

            if (!$hasOverlap) {
                $slots[] = minutesToTime($slotStart);
            }
        }

        if ($slots !== []) {
            $availableByDate[$date] = $slots;
        }
    }

    return $availableByDate;
}

/**
 * Returns all clients ordered by name.
 *
 * @return list<array<string, mixed>>
 */
function fetchAllClients(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, phone, gender
         FROM clients
         ORDER BY name ASC'
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Finds a client by ID.
 *
 * @return array<string, mixed>|null
 */
function findClientById(PDO $pdo, int $clientId): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, phone, gender FROM clients WHERE id = :id');
    $stmt->bindValue(':id', $clientId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Checks whether a client phone is already registered.
 */
function isClientPhoneTaken(PDO $pdo, string $phone): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM clients WHERE phone = :phone');
    $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
    $stmt->execute();

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Creates a scheduled appointment (and optionally a new client) inside a transaction.
 *
 * @param array{name: string, phone: string, gender: string}|null $newClientData
 */
function createAppointment(
    PDO $pdo,
    ?int $existingClientId,
    ?array $newClientData,
    int $masterId,
    int $serviceId,
    string $appointmentDate,
    string $startTime
): int {
    $pdo->beginTransaction();

    try {
        $clientId = $existingClientId;

        if ($clientId === null) {
            if ($newClientData === null) {
                throw new InvalidArgumentException('Данные клиента не указаны.');
            }

            $clientStmt = $pdo->prepare(
                'INSERT INTO clients (name, phone, gender)
                 VALUES (:name, :phone, :gender)'
            );
            $clientStmt->bindValue(':name', $newClientData['name'], PDO::PARAM_STR);
            $clientStmt->bindValue(':phone', $newClientData['phone'], PDO::PARAM_STR);
            $clientStmt->bindValue(':gender', $newClientData['gender'], PDO::PARAM_STR);
            $clientStmt->execute();
            $clientId = (int) $pdo->lastInsertId();
        }

        $appStmt = $pdo->prepare(
            'INSERT INTO appointments (client_id, master_id, appointment_date, start_time, status)
             VALUES (:client_id, :master_id, :appointment_date, :start_time, :status)'
        );
        $appStmt->bindValue(':client_id', $clientId, PDO::PARAM_INT);
        $appStmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
        $appStmt->bindValue(':appointment_date', $appointmentDate, PDO::PARAM_STR);
        $appStmt->bindValue(':start_time', $startTime, PDO::PARAM_STR);
        $appStmt->bindValue(':status', 'запланировано', PDO::PARAM_STR);
        $appStmt->execute();

        $appointmentId = (int) $pdo->lastInsertId();

        $serviceStmt = $pdo->prepare(
            'INSERT INTO appointment_services (appointment_id, service_id)
             VALUES (:appointment_id, :service_id)'
        );
        $serviceStmt->bindValue(':appointment_id', $appointmentId, PDO::PARAM_INT);
        $serviceStmt->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
        $serviceStmt->execute();

        $pdo->commit();

        return $appointmentId;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
