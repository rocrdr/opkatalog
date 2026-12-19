<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';
require_once __DIR__ . '/../includes/db_daten.php';

$errorMsg = '';
$demoFach = (($_GET['cont'] ?? '') === 'login_anae' || ($_POST['demo_fach'] ?? '') === 'anae') ? 'anae' : 'uch';
$isAnaeDemo = ($demoFach === 'anae');
$formAction = $isAnaeDemo ? 'index.php?cont=login_anae' : 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['demo_role'])) {
    if (!csrf_verify()) {
        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte erneut versuchen.';
    } else {
        $role = (string)$_POST['demo_role'];
        $config = opk_get_config();
        $demoAccounts = $config['demo_accounts'] ?? [];

        if (!isset($demoAccounts[$role]) || empty($demoAccounts[$role]['pass'])) {
            $errorMsg = 'Demo-Zugang ist aktuell nicht konfiguriert.';
        } else {
            $mysqli = opk_db();
            $fb = opk_fachbereich_by_slug($mysqli, $demoFach);
            $fachId = (int)$fb['idFachbereich'];

            if ($isAnaeDemo) {
                $user = ($role === 'boss') ? 'ANAE_CA' : 'ANAE_AA';
            } else {
                $user = (string)($demoAccounts[$role]['kurz'] ?? '');
            }
            $pass = (string)($demoAccounts[$role]['pass'] ?? '');

            if ($user === '') {
                $errorMsg = 'Demo-Zugang ist aktuell nicht konfiguriert.';
            } elseif ($stm = $mysqli->prepare(
                'SELECT u.idUser, u.name, u.kurz, u.passwort, g.gruppe,
                        u.idFachbereich,
                        fb.bezeichnung AS fach_bezeichnung,
                        fb.katalog_label,
                        fb.region_label
                 FROM users u
                 INNER JOIN `groups` g ON u.idgroup = g.idgroup
                 INNER JOIN fachbereiche fb ON u.idFachbereich = fb.idFachbereich
                 WHERE u.kurz = ? AND u.idFachbereich = ?
                 LIMIT 1'
            )) {
                $stm->bind_param('si', $user, $fachId);
                $stm->execute();
                $rows = opk_stmt_fetch_all($stm);
                $stm->close();

                if (!empty($rows)) {
                    $row = $rows[0];
                    $passwort = (string)($row['passwort'] ?? '');
                    if ($passwort !== '' && password_verify($pass, $passwort)) {
                        session_regenerate_id(true);
                        $_SESSION['kurz'] = (string)$row['kurz'];
                        $_SESSION['name'] = (string)$row['name'];
                        $_SESSION['gruppe'] = (string)$row['gruppe'];
                        $_SESSION['id'] = (int)$row['idUser'];
                        $_SESSION['idFachbereich'] = (int)$row['idFachbereich'];
                        $_SESSION['katalog_label'] = (string)$row['katalog_label'];
                        $_SESSION['region_label'] = (string)$row['region_label'];
                        $_SESSION['fach'] = $isAnaeDemo ? '_anae' : '';
                        $_SESSION['member'] = $isAnaeDemo ? '_anae' : '';
                        $_SESSION['jumbo'] = 'Demo – ' . (string)$row['fach_bezeichnung'];
                        $_SESSION['login'] = 'ok';
                        redirect_to('index.php');
                    }
                }
                $errorMsg = 'Demo-Login fehlgeschlagen. Bitte Datenbank-Migration bzw. Konfiguration prüfen.';
            } else {
                $errorMsg = 'Demo-Login fehlgeschlagen. Bitte Konfiguration prüfen.';
            }
        }
    }
}

$userDesc = $isAnaeDemo
    ? 'Eigene Rotationen, Fortbildungen &amp; Verfahren pflegen'
    : 'Eigene Rotationen, Fortbildungen &amp; OPs pflegen';
?>

<?php if ($errorMsg !== '') : ?>
    <div class="alert alert-danger text-center mb-3" role="alert"><?php echo e($errorMsg); ?></div>
<?php endif; ?>

<h2 class="h5 fw-bold text-center mb-3">
    <?php echo $isAnaeDemo ? 'Anästhesiologie-Demo testen' : 'Demo-Version direkt testen'; ?>
</h2>
<p class="text-muted small text-center mb-4">
    Wählen Sie eine Rolle aus, um die Funktionen der elektronischen Weiterbildungsübersicht unverbindlich zu testen.
</p>

<form method="post" action="<?php echo e($formAction); ?>" class="mb-3">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="demo_role" value="boss">
    <input type="hidden" name="demo_fach" value="<?php echo e($demoFach); ?>">
    <div class="p-3 rounded-3 border bg-light text-center">
        <div class="fw-semibold mb-1">Chefarzt / Oberarzt</div>
        <div class="text-muted small mb-2">Abteilungsübersicht aller Ärzte in Weiterbildung</div>
        <button type="submit" class="btn btn-success w-100">Login (Demo-Version)</button>
    </div>
</form>

<form method="post" action="<?php echo e($formAction); ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="demo_role" value="user">
    <input type="hidden" name="demo_fach" value="<?php echo e($demoFach); ?>">
    <div class="p-3 rounded-3 border bg-light text-center">
        <div class="fw-semibold mb-1">Arzt in Weiterbildung</div>
        <div class="text-muted small mb-2"><?php echo $userDesc; ?></div>
        <button type="submit" class="btn btn-primary w-100">Login (Demo-Version)</button>
    </div>
</form>
