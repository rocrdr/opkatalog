<?php
declare(strict_types=1);

/**
 * Lädt die Konfiguration aus db_config.php oder aus Umgebungsvariablen.
 *
 * @return array<string, mixed>
 */
function opk_get_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = __DIR__ . '/db_config.php';
    if (is_file($configPath)) {
        $loaded = require $configPath;
        if (is_array($loaded)) {
            $config = $loaded;
            return $config;
        }
    }

    $envHost = getenv('OPKATALOG_DB_HOST');
    if ($envHost !== false && $envHost !== '') {
        $config = [
            'debug' => getenv('OPKATALOG_DEBUG') === '1',
            'db' => [
                'host' => $envHost,
                'port' => (int)(getenv('OPKATALOG_DB_PORT') ?: 3306),
                'user' => (string)(getenv('OPKATALOG_DB_USER') ?: ''),
                'pass' => (string)(getenv('OPKATALOG_DB_PASS') ?: ''),
                'name' => (string)(getenv('OPKATALOG_DB_NAME') ?: ''),
                'charset' => 'utf8mb4',
            ],
            'db_by_fach' => ['_uch' => [], '_ach' => []],
            'demo_accounts' => [
                'boss' => [
                    'kurz' => (string)(getenv('OPKATALOG_DEMO_BOSS_USER') ?: 'WEIT1'),
                    'pass' => (string)(getenv('OPKATALOG_DEMO_BOSS_PASS') ?: ''),
                ],
                'user' => [
                    'kurz' => (string)(getenv('OPKATALOG_DEMO_USER_USER') ?: 'TEST1'),
                    'pass' => (string)(getenv('OPKATALOG_DEMO_USER_PASS') ?: ''),
                ],
            ],
        ];
        return $config;
    }

    http_response_code(500);
    exit('Datenbankkonfiguration fehlt. Bitte includes/db_config.example.php nach includes/db_config.php kopieren und konfigurieren.');
}

$opkConfig = opk_get_config();

/* Fehlermeldungen je nach Konfiguration (im Produktivbetrieb deaktiviert) */
if (!empty($opkConfig['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/* Fachbereichs-Status in Session setzen (ohne doppelte DB-Verbindungsblöcke) */
if (!isset($_SESSION['fach'])) {
    if (isset($_GET['cont'])) {
        switch ($_GET['cont']) {
            case 'login_uch':
            case 'register_uch':
                $_SESSION['member'] = '_uch';
                $_SESSION['jumbo'] = 'Orthopädie / Unfallchirurgie';
                break;

            case 'login_ach':
            case 'register_ach':
                $_SESSION['member'] = '_ach';
                $_SESSION['jumbo'] = 'Visceralchirurgie';
                break;

            case 'login_anae':
                $_SESSION['member'] = '_anae';
                $_SESSION['jumbo'] = 'Demo – Anästhesiologie';
                break;

            default:
                $_SESSION['member'] = $_SESSION['member'] ?? '';
                $_SESSION['jumbo'] = $_SESSION['jumbo'] ?? 'Demo - Orthopädie / Unfallchirurgie';
                break;
        }
    }
}

/**
 * Liefert die aktive Fachbereichs-ID aus der Session (Fallback: 1 = Ortho/UCH).
 */
function opk_fachbereich_id(): int
{
    $id = (int)($_SESSION['idFachbereich'] ?? 1);
    return $id >= 1 ? $id : 1;
}

/**
 * Lädt Metadaten eines Fachbereichs anhand seines Slugs aus der DB (mit sicherem Fallback).
 *
 * @return array<string, mixed>
 */
function opk_fachbereich_by_slug(mysqli $mysqli, string $slug): array
{
    $fallback = [
        'idFachbereich' => ($slug === 'anae') ? 3 : (($slug === 'ach') ? 2 : 1),
        'slug' => $slug,
        'bezeichnung' => ($slug === 'anae')
            ? 'Anästhesiologie'
            : (($slug === 'ach') ? 'Visceralchirurgie' : 'Orthopädie / Unfallchirurgie'),
        'katalog_label' => ($slug === 'anae') ? 'Verfahren' : 'Operationen',
        'region_label' => ($slug === 'anae') ? 'Katalog-Bereiche' : 'OP-Regionen',
    ];

    if ($stmt = $mysqli->prepare(
        'SELECT idFachbereich, slug, bezeichnung, katalog_label, region_label
         FROM fachbereiche
         WHERE slug = ? AND aktiv = 1
         LIMIT 1'
    )) {
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $rows = opk_stmt_fetch_all($stmt);
        $stmt->close();
        if (!empty($rows)) {
            $row = $rows[0];
            return [
                'idFachbereich' => (int)$row['idFachbereich'],
                'slug' => (string)$row['slug'],
                'bezeichnung' => (string)$row['bezeichnung'],
                'katalog_label' => (string)$row['katalog_label'],
                'region_label' => (string)$row['region_label'],
            ];
        }
    }

    return $fallback;
}

/**
 * Stellt eine zentrale MySQLi-Verbindung bereit und hält sie für Folgeabfragen offen.
 */
function opk_db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        try {
            if (@$conn->ping()) {
                return $conn;
            }
        } catch (Throwable $e) {
            $conn = null;
        }
    }

    $config = opk_get_config();
    $db = $config['db'];
    $fachKey = $_SESSION['fach'] ?? '';
    if ($fachKey !== '' && !empty($config['db_by_fach'][$fachKey]) && is_array($config['db_by_fach'][$fachKey])) {
        $db = array_merge($db, $config['db_by_fach'][$fachKey]);
    }

    if (!extension_loaded('mysqli')) {
        http_response_code(500);
        exit('Die PHP-Erweiterung mysqli ist nicht aktiviert.');
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = mysqli_init();
    if (!$conn instanceof mysqli) {
        http_response_code(500);
        exit('Datenbankinitialisierung fehlgeschlagen.');
    }

    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
    $connected = @$conn->real_connect(
        (string)$db['host'],
        (string)$db['user'],
        (string)$db['pass'],
        (string)$db['name'],
        (int)($db['port'] ?? 3306)
    );

    if (!$connected || $conn->connect_error) {
        error_log('DB-Verbindungsfehler: ' . $conn->connect_error);
        http_response_code(500);
        exit('Datenbankverbindung aktuell nicht verfügbar.');
    }

    $charset = (string)($db['charset'] ?? 'utf8mb4');
    if (!$conn->set_charset($charset)) {
        if (!$conn->set_charset('utf8')) {
            error_log('Fehler beim Setzen des Zeichensatzes: ' . $conn->error);
        }
    }

    return $conn;
}

/**
 * Liest alle Zeilen eines ausgeführten Prepared Statements als assoziatives Array.
 * Nutzt get_result() falls mysqlnd aktiv ist, sonst einen sicheren bind_result()-Fallback.
 *
 * @return array<int, array<string, mixed>>
 */
function opk_stmt_fetch_all(mysqli_stmt $stmt): array
{
    if (method_exists($stmt, 'get_result')) {
        $res = $stmt->get_result();
        if ($res instanceof mysqli_result) {
            $rows = $res->fetch_all(MYSQLI_ASSOC);
            $res->free();
            return $rows;
        }
    }

    $meta = $stmt->result_metadata();
    if (!$meta) {
        return [];
    }

    $fields = [];
    $row = [];
    $bindParams = [];
    while ($field = $meta->fetch_field()) {
        $fields[] = $field->name;
        $row[$field->name] = null;
        $bindParams[] = &$row[$field->name];
    }
    $meta->free();

    if ($bindParams === []) {
        return [];
    }

    call_user_func_array([$stmt, 'bind_result'], $bindParams);
    $rows = [];
    while ($stmt->fetch()) {
        $copy = [];
        foreach ($fields as $name) {
            $copy[$name] = $row[$name];
        }
        $rows[] = $copy;
    }

    return $rows;
}

/**
 * Liest Spaltennamen (in exakter SELECT-Reihenfolge) und numerisch indizierte Zeilen
 * eines ausgeführten Prepared Statements – ideal für dynamische Pivot-Tabellen mit doppelten Spaltennamen.
 *
 * @return array{columns: array<int, string>, rows: array<int, array<int, mixed>>}
 */
function opk_stmt_fetch_columns(mysqli_stmt $stmt): array
{
    $meta = $stmt->result_metadata();
    if (!$meta) {
        return ['columns' => [], 'rows' => []];
    }

    $columns = [];
    $row = [];
    $bindParams = [];
    $idx = 0;
    while ($field = $meta->fetch_field()) {
        $columns[$idx] = $field->name;
        $row[$idx] = null;
        $bindParams[$idx] = &$row[$idx];
        $idx++;
    }
    $meta->free();

    if ($bindParams === []) {
        return ['columns' => [], 'rows' => []];
    }

    call_user_func_array([$stmt, 'bind_result'], $bindParams);
    $rows = [];
    while ($stmt->fetch()) {
        $copy = [];
        for ($i = 0; $i < $idx; $i++) {
            $copy[$i] = $row[$i];
        }
        $rows[] = $copy;
    }

    return ['columns' => $columns, 'rows' => $rows];
}
