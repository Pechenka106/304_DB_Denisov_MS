<?php

declare(strict_types=1);

const DEFAULT_DATABASE_PATH = __DIR__ . '/haircut.db';
const ACTIVE_MASTER_STATUS = 'работает';

/**
 * Opens a PDO connection to the SQLite database.
 */
function createDatabaseConnection(string $databasePath = DEFAULT_DATABASE_PATH): PDO
{
    if (!is_file($databasePath)) {
        throw new RuntimeException('Database file not found: ' . $databasePath);
    }

    $pdo = new PDO('sqlite:' . $databasePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

/**
 * Returns active masters as an associative array [id => name].
 *
 * @return array<int, string>
 */
function fetchActiveMasters(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name
         FROM masters
         WHERE status = :status
         ORDER BY id ASC'
    );
    $stmt->bindValue(':status', ACTIVE_MASTER_STATUS, PDO::PARAM_STR);
    $stmt->execute();

    $masters = [];
    foreach ($stmt->fetchAll() as $row) {
        $masters[(int) $row['id']] = (string) $row['name'];
    }

    return $masters;
}

/**
 * Returns completed services for active masters sorted by master name and work date.
 *
 * @return list<array{
 *     master_id: int|string,
 *     master_name: string,
 *     work_date: string,
 *     service_name: string,
 *     price: float|int|string
 * }>
 */
function fetchCompletedServices(PDO $pdo, ?int $masterId = null): array
{
    $sql = 'SELECT
                m.id AS master_id,
                m.name AS master_name,
                cw.work_date AS work_date,
                s.name AS service_name,
                cw.price AS price
            FROM completed_works cw
            INNER JOIN masters m ON m.id = cw.master_id
            INNER JOIN services s ON s.id = cw.service_id
            WHERE m.status = :status';

    if ($masterId !== null) {
        $sql .= ' AND m.id = :master_id';
    }

    $sql .= ' ORDER BY m.name ASC, cw.work_date ASC, cw.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':status', ACTIVE_MASTER_STATUS, PDO::PARAM_STR);

    if ($masterId !== null) {
        $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Validates raw master ID input against active masters.
 *
 * @param array<int, string> $activeMasters
 * @return array{valid: bool, masterId: ?int}
 */
function validateMasterIdInput(string $rawInput, array $activeMasters): array
{
    $trimmed = trim($rawInput);
    if ($trimmed === '') {
        return ['valid' => true, 'masterId' => null];
    }

    if (preg_match('/^\d+$/', $trimmed) !== 1) {
        return ['valid' => false, 'masterId' => null];
    }

    $masterId = (int) $trimmed;
    if (!array_key_exists($masterId, $activeMasters)) {
        return ['valid' => false, 'masterId' => null];
    }

    return ['valid' => true, 'masterId' => $masterId];
}

/**
 * Formats service price consistently across CLI and web outputs.
 */
function formatServicePrice(float|int|string $price): string
{
    return number_format((float) $price, 2, '.', '');
}
