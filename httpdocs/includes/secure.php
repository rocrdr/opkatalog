<?php
declare(strict_types=1);

if (!defined('OPK_OB_STARTED')) {
    define('OPK_OB_STARTED', true);
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    );

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/', '', $isHttps, true);
    }
    session_start();
}

$host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
$uri = rtrim(dirname((string)($_SERVER['PHP_SELF'] ?? '/index.php')), '/\\');
$extra = '';

/**
 * HTML-sichere Ausgabe ohne PHP-8.1+-Deprecation bei null.
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sauberer HTTP-Redirect (relativer Pfad innerhalb der App) mit Beendigung des Skripts.
 */
function redirect_to(string $relativeUrl): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $cleanUrl = str_replace(["\r", "\n"], '', $relativeUrl);
    if (!headers_sent()) {
        header('Location: ' . $cleanUrl);
    } else {
        echo '<meta http-equiv="refresh" content="0;url=' . e($cleanUrl) . '">';
    }
    exit;
}

/**
 * Prüft, ob ein Benutzer vollständig eingeloggt ist.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['login']) && $_SESSION['login'] === 'ok';
}

/**
 * Erzeugt bzw. liefert das aktuelle CSRF-Token der Session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Gibt ein verstecktes CSRF-Formularfeld zurück.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifiziert das übermittelte CSRF-Token aus POST-Daten.
 */
function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Zugriffsberechtigung für geschützte Seiten prüfen.
 */
function secure_lesen(string $login): bool
{
    if (isset($_SESSION['login']) && $_SESSION['login'] === $login) {
        return true;
    }
    redirect_to('index.php?cont=login');
}

/**
 * Zugriffsberechtigung für Dashboard-Blöcke nach Rolle prüfen.
 *
 * @param array<int, string> $person
 */
function secure_content_anzeigen(array $person): bool
{
    return isset($_SESSION['login'], $_SESSION['gruppe'])
        && $_SESSION['login'] === 'ok'
        && in_array($_SESSION['gruppe'], $person, true);
}

/**
 * Zugriffsberechtigung für Bearbeiten / Löschen / Detailansichten prüfen.
 *
 * @param array<int, string> $person
 */
function secure_bearbeiten(string $link, array $person): bool
{
    global $extra;
    $extra = $link;

    if (!isset($_SESSION['login'], $_SESSION['gruppe']) || $_SESSION['login'] !== 'ok') {
        redirect_to($link);
    }

    if (!in_array($_SESSION['gruppe'], $person, true)) {
        redirect_to($link);
    }

    if ($_SESSION['gruppe'] === 'user') {
        $sessionId = (int)($_SESSION['id'] ?? 0);
        $hasGetId = isset($_GET['id']) && is_numeric($_GET['id']);
        $hasPostId = isset($_POST['id']) && is_numeric($_POST['id']);

        $matchesPost = !$hasGetId && $hasPostId && $sessionId === (int)$_POST['id'];
        $matchesGet = !$hasPostId && $hasGetId && $sessionId === (int)$_GET['id'];
        $matchesBoth = $hasPostId && $hasGetId
            && $sessionId === (int)$_POST['id']
            && $sessionId === (int)$_GET['id'];

        if (!($matchesPost || $matchesGet || $matchesBoth)) {
            redirect_to($link);
        }
    }

    return true;
}

/**
 * Zugriffsberechtigung für Aktions-Links (z. B. Bearbeiten/Löschen-Buttons) prüfen.
 *
 * @param array<int, string> $person
 */
function secure_links($id, array $person): bool
{
    if (!isset($_SESSION['login'], $_SESSION['gruppe']) || $_SESSION['login'] !== 'ok') {
        return false;
    }
    if (!in_array($_SESSION['gruppe'], $person, true)) {
        return false;
    }
    if ($_SESSION['gruppe'] === 'user') {
        return isset($_SESSION['id']) && (int)$_SESSION['id'] === (int)$id;
    }
    return true;
}

/**
 * SQL-Filterbedingung für Benutzerrolle 'user' liefern.
 */
function secure_data(): string
{
    if (isset($_SESSION['gruppe']) && $_SESSION['gruppe'] === 'user') {
        return 'AND u.idUser=' . (int)($_SESSION['id'] ?? 0);
    }
    return '';
}

/**
 * Liefert die Bootstrap-/CSS-Ampelklasse anhand des prozentualen Fortschritts:
 * 0 = rot, < 50% = orange (begonnen), >= 50% = gelb (in Arbeit), >= 100% = grün.
 */
function op_status_class($count, $target): string
{
    $c = (int)($count ?? 0);
    $t = (int)($target ?? 0);

    if ($c <= 0) {
        return 'status-red';
    }
    if ($t <= 0 || $c >= $t) {
        return 'status-green';
    }
    if (($c * 2) < $t) {
        return 'status-orange';
    }
    return 'status-yellow';
}

/**
 * Liefert den niedrigeren (kritischeren) von zwei Ampel-Statuswerten.
 * Priorität: status-red > status-orange > status-yellow > status-green.
 */
function op_status_worst(string $current, string $candidate): string
{
    if ($current === '') {
        return $candidate;
    }
    $priority = [
        'status-green' => 1,
        'status-yellow' => 2,
        'status-orange' => 3,
        'status-red' => 4,
    ];
    return (($priority[$candidate] ?? 0) > ($priority[$current] ?? 0)) ? $candidate : $current;
}

/**
 * Liefert die CSS-Klasse für eine OP-Region (1..15).
 */
function op_region_class($regionId): string
{
    $id = (int)$regionId;
    if ($id >= 1) {
        return 'region-' . ((($id - 1) % 15) + 1);
    }
    return '';
}
