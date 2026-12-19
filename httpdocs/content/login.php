<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';
require_once __DIR__ . '/../includes/db_daten.php';

$member = (string)($_SESSION['member'] ?? '');
$errorMsg = '';

if (isset($_SESSION['login'], $_GET['f']) && $_SESSION['login'] === 'pass' && $_GET['f'] === '2') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_verify()) {
            $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
        } else {
            $newPass = (string)($_POST['pass_neu'] ?? '');
            if (trim($newPass) === '') {
                $errorMsg = 'Bitte ein gültiges Passwort eingeben.';
            } else {
                $mysqli = opk_db();
                if ($stmt = $mysqli->prepare('UPDATE users SET passwort = ? WHERE idUser = ?')) {
                    $passein = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
                    $id = (int)($_SESSION['id'] ?? 0);
                    $_SESSION['login'] = 'false';

                    $stmt->bind_param('si', $passein, $id);
                    $stmt->execute();
                    $stmt->close();
                }
                redirect_to('index.php?cont=login' . $member);
            }
        }
    }
    ?>
    <div class="alert alert-warning text-center mb-3" role="alert">
        Noch kein Passwort vorhanden! Bitte ein neues Passwort festlegen.
    </div>
    <?php if ($errorMsg !== '') : ?>
        <div class="alert alert-danger text-center mb-3" role="alert"><?php echo e($errorMsg); ?></div>
    <?php endif; ?>
    <form method="post" action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
            <label for="login-kurz-set" class="form-label fw-semibold">Kürzel</label>
            <input id="login-kurz-set" class="form-control text-center" type="text" name="kurz"
                   value="<?php echo e($_SESSION['kurz'] ?? ''); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="login-pass-neu" class="form-label fw-semibold">Neues Passwort <span class="text-danger">*</span></label>
            <input id="login-pass-neu" class="form-control text-center" type="password" name="pass_neu"
                   autocomplete="new-password" required>
        </div>
        <div class="d-grid gap-2">
            <button class="btn btn-success" type="submit">Absenden</button>
            <a class="btn btn-outline-danger" href="index.php?cont=login<?php echo e($member); ?>">Zurück</a>
        </div>
    </form>
    <?php
} else {
    if (isset($_GET['f']) && $_GET['f'] === '1') {
        $_SESSION['login'] = 'false';
        $errorMsg = 'Login-Daten nicht korrekt bzw. bitte registrieren.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kurz'])) {
        if (!csrf_verify()) {
            $errorMsg = 'Ungültiges Sicherheitstoken. Bitte erneut versuchen.';
        } else {
            $user = strtoupper(trim((string)($_POST['kurz'] ?? '')));
            $pass = (string)($_POST['passwort'] ?? '');

            $uid = null;
            $name = null;
            $kurz = null;
            $passwort = null;
            $gruppe = null;
            $userFachId = 1;
            $userKatalogLabel = 'Operationen';
            $userRegionLabel = 'OP-Regionen';
            $userFachBez = 'Orthopädie / Unfallchirurgie';

            $mysqli = opk_db();
            $slug = ($member === '_ach') ? 'ach' : (($member === '_anae') ? 'anae' : 'uch');
            $targetFach = opk_fachbereich_by_slug($mysqli, $slug);
            $targetFachId = (int)$targetFach['idFachbereich'];

            $loginSql = 'SELECT u.idUser, u.name, u.kurz, u.passwort, g.gruppe,
                                u.idFachbereich,
                                fb.bezeichnung AS fach_bezeichnung,
                                fb.katalog_label,
                                fb.region_label
                         FROM users u
                         INNER JOIN `groups` g ON u.idgroup = g.idgroup
                         INNER JOIN fachbereiche fb ON u.idFachbereich = fb.idFachbereich
                         WHERE u.kurz = ? AND u.idFachbereich = ?
                         LIMIT 1';

            $rows = [];
            if ($stm = $mysqli->prepare($loginSql)) {
                $stm->bind_param('si', $user, $targetFachId);
                $stm->execute();
                $rows = opk_stmt_fetch_all($stm);
                $stm->close();
            }

            // Fallback für _ach, solange keine separaten ACH-Benutzerkonten angelegt sind
            if (empty($rows) && $member === '_ach' && $targetFachId !== 1) {
                $fallbackFachId = 1;
                if ($stm = $mysqli->prepare($loginSql)) {
                    $stm->bind_param('si', $user, $fallbackFachId);
                    $stm->execute();
                    $rows = opk_stmt_fetch_all($stm);
                    $stm->close();
                }
            }

            if (!empty($rows)) {
                $row = $rows[0];
                $uid = (int)$row['idUser'];
                $name = (string)$row['name'];
                $kurz = (string)$row['kurz'];
                $passwort = $row['passwort'];
                $gruppe = (string)$row['gruppe'];
                $userFachId = (int)$row['idFachbereich'];
                $userFachBez = (string)$row['fach_bezeichnung'];
                $userKatalogLabel = (string)$row['katalog_label'];
                $userRegionLabel = (string)$row['region_label'];
            }

            if ($kurz !== null && strcasecmp($user, $kurz) === 0 && ($passwort === null || $passwort === '')) {
                session_regenerate_id(true);
                $_SESSION['login'] = 'pass';
                $_SESSION['kurz'] = $kurz;
                $_SESSION['id'] = $uid;
                $_SESSION['idFachbereich'] = $userFachId;
                redirect_to('index.php?cont=login' . $member . '&f=2');
            } elseif ($kurz !== null && strcasecmp($user, $kurz) === 0 && is_string($passwort) && password_verify($pass, $passwort)) {
                session_regenerate_id(true);
                $_SESSION['kurz'] = $kurz;
                $_SESSION['name'] = $name;
                $_SESSION['gruppe'] = $gruppe;
                $_SESSION['id'] = $uid;
                $_SESSION['idFachbereich'] = $userFachId;
                $_SESSION['katalog_label'] = $userKatalogLabel;
                $_SESSION['region_label'] = $userRegionLabel;
                $_SESSION['jumbo'] = $userFachBez;
                $_SESSION['login'] = 'ok';
                $_SESSION['fach'] = $member;
                redirect_to('index.php');
            } else {
                redirect_to('index.php?cont=login' . $member . '&f=1');
            }
        }
    }
    ?>
    <?php if ($errorMsg !== '') : ?>
        <div class="alert alert-danger text-center mb-3" role="alert"><?php echo e($errorMsg); ?></div>
    <?php endif; ?>
    <form method="post" action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
            <label for="login-kurz" class="form-label fw-semibold">Login-Kürzel <span class="text-danger">*</span></label>
            <input id="login-kurz" class="form-control text-center" type="text" name="kurz"
                   minlength="4" maxlength="5" placeholder="XXX1" pattern=".{4,5}" title="XXX1"
                   autocomplete="username" data-transform="uppercase" required>
        </div>
        <div class="mb-3">
            <label for="login-passwort" class="form-label fw-semibold">Passwort</label>
            <input id="login-passwort" type="password" class="form-control text-center"
                   name="passwort" autocomplete="current-password">
        </div>
        <div class="d-grid">
            <button type="submit" class="btn btn-success btn-lg">Login</button>
        </div>
    </form>
    <?php
}
