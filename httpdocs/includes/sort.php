<?php
declare(strict_types=1);

/**
 * Ermittelt sichere Sortierparameter gegen eine Spalten-Whitelist.
 *
 * @param array<int, string> $allowedColumns
 * @return array{column: string, sql_column: string, current_dir: string, next_dir: string}
 */
function opk_get_sort(array $allowedColumns, string $defaultColumn): array
{
    $requestedColumn = $_GET['spalte'] ?? '';
    $selectedColumn = $defaultColumn;

    if (is_string($requestedColumn) && $requestedColumn !== '') {
        foreach ($allowedColumns as $allowed) {
            if (strcasecmp($requestedColumn, $allowed) === 0) {
                $selectedColumn = $allowed;
                break;
            }
        }
    }

    $requestedSort = strtolower((string)($_GET['sort'] ?? 'asc'));
    if ($requestedSort === 'desc') {
        $currentDir = 'DESC';
        $nextDir = 'asc';
    } else {
        $currentDir = 'ASC';
        $nextDir = 'desc';
    }

    $sqlColumn = '`' . str_replace('`', '``', $selectedColumn) . '`';

    return [
        'column' => $selectedColumn,
        'sql_column' => $sqlColumn,
        'current_dir' => $currentDir,
        'next_dir' => $nextDir,
    ];
}
