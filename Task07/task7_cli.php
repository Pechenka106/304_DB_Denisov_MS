<?php

declare(strict_types=1);

require_once __DIR__ . '/database.php';

/**
 * Pads a UTF-8 string to a given character width.
 */
function padMultibyteString(string $text, int $targetWidth, bool $alignRight = false): string
{
    $length = mb_strlen($text, 'UTF-8');
    $padding = max(0, $targetWidth - $length);

    if ($alignRight) {
        return str_repeat(' ', $padding) . $text;
    }

    return $text . str_repeat(' ', $padding);
}

/**
 * Builds a horizontal border line for the Unicode box-drawing table.
 *
 * @param list<int> $columnWidths
 */
function buildTableBorder(array $columnWidths, string $left, string $middle, string $right): string
{
    $segments = [];
    foreach ($columnWidths as $width) {
        $segments[] = str_repeat('─', $width + 2);
    }

    return $left . implode($middle, $segments) . $right . PHP_EOL;
}

/**
 * Formats a single table row using box-drawing separators.
 *
 * @param list<string> $cells
 * @param list<int> $columnWidths
 * @param list<bool> $rightAlignedColumns
 */
function buildTableRow(array $cells, array $columnWidths, array $rightAlignedColumns): string
{
    $formattedCells = [];
    foreach ($cells as $index => $cell) {
        $alignRight = $rightAlignedColumns[$index] ?? false;
        $formattedCells[] = ' ' . padMultibyteString($cell, $columnWidths[$index], $alignRight) . ' ';
    }

    return '│' . implode('│', $formattedCells) . '│' . PHP_EOL;
}

/**
 * Renders headers and rows as a Unicode pseudographics table.
 *
 * @param list<string> $headers
 * @param list<list<string>> $rows
 * @param list<bool> $rightAlignedColumns
 */
function renderConsoleTable(array $headers, array $rows, array $rightAlignedColumns = []): string
{
    $columnWidths = [];
    foreach ($headers as $index => $header) {
        $columnWidths[$index] = mb_strlen($header, 'UTF-8');
    }

    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $cellWidth = mb_strlen($cell, 'UTF-8');
            if ($cellWidth > $columnWidths[$index]) {
                $columnWidths[$index] = $cellWidth;
            }
        }
    }

    $output = buildTableBorder($columnWidths, '┌', '┬', '┐');
    $output .= buildTableRow($headers, $columnWidths, array_fill(0, count($headers), false));
    $output .= buildTableBorder($columnWidths, '├', '┼', '┤');

    foreach ($rows as $row) {
        $output .= buildTableRow($row, $columnWidths, $rightAlignedColumns);
    }

    $output .= buildTableBorder($columnWidths, '└', '┴', '┘');

    return $output;
}

/**
 * Prompts the user to select an active master ID or press Enter for all masters.
 *
 * @param array<int, string> $activeMasters
 */
function promptMasterSelection(array $activeMasters): ?int
{
    echo "Список мастеров:" . PHP_EOL;
    foreach ($activeMasters as $id => $name) {
        echo sprintf("  %d — %s%s", $id, $name, PHP_EOL);
    }

    while (true) {
        echo "Введите номер мастера (или нажмите Enter для вывода всех): ";
        $line = fgets(STDIN);

        if ($line === false) {
            fwrite(STDERR, PHP_EOL . "Ошибка чтения ввода." . PHP_EOL);
            exit(1);
        }

        $validation = validateMasterIdInput($line, $activeMasters);
        if ($validation['valid']) {
            return $validation['masterId'];
        }

        echo "Ошибка: неверный номер мастера. Повторите ввод." . PHP_EOL;
    }
}

try {
    $pdo = createDatabaseConnection();
    $activeMasters = fetchActiveMasters($pdo);

    if ($activeMasters === []) {
        echo "В базе данных нет действующих мастеров." . PHP_EOL;
        exit(0);
    }

    $selectedMasterId = promptMasterSelection($activeMasters);
    $services = fetchCompletedServices($pdo, $selectedMasterId);

    if ($services === []) {
        echo "Оказанных услуг не найдено." . PHP_EOL;
        exit(0);
    }

    $headers = ['Номер мастера', 'ФИО', 'Дата работы', 'Услуга', 'Стоимость'];
    $rows = [];
    foreach ($services as $service) {
        $rows[] = [
            (string) $service['master_id'],
            (string) $service['master_name'],
            (string) $service['work_date'],
            (string) $service['service_name'],
            formatServicePrice($service['price']),
        ];
    }

    echo renderConsoleTable($headers, $rows, [true, false, false, false, true]);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
