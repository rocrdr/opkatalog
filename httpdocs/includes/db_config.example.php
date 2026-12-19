<?php
declare(strict_types=1);

return [
    'debug' => false,
    'db' => [
        'host' => getenv('OPKATALOG_DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('OPKATALOG_DB_PORT') ?: 3306),
        'user' => getenv('OPKATALOG_DB_USER') ?: 'YOUR_DB_USER',
        'pass' => getenv('OPKATALOG_DB_PASS') ?: 'YOUR_DB_PASSWORD',
        'name' => getenv('OPKATALOG_DB_NAME') ?: 'YOUR_DB_NAME',
        'charset' => 'utf8mb4',
    ],
    // Optional: separate Datenbanken pro Fachbereich (falls später getrennt)
    'db_by_fach' => [
        '_uch' => [],
        '_ach' => [],
    ],
    // Serverseitige Demo-Zugangsdaten (werden nicht ins HTML geschrieben)
    'demo_accounts' => [
        'boss' => [
            'kurz' => getenv('OPKATALOG_DEMO_BOSS_USER') ?: 'DEMO_BOSS',
            'pass' => getenv('OPKATALOG_DEMO_BOSS_PASS') ?: 'CHANGE_ME',
        ],
        'user' => [
            'kurz' => getenv('OPKATALOG_DEMO_USER_USER') ?: 'DEMO_USER',
            'pass' => getenv('OPKATALOG_DEMO_USER_PASS') ?: 'CHANGE_ME',
        ],
    ],
];
