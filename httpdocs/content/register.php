<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';
require_once __DIR__ . '/../includes/db_daten.php';

$_SESSION['name'] = 'neuen Benutzer';
$member = (string)($_SESSION['member'] ?? '');
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
    if (!csrf_verify()) {
        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $kurz = strtoupper(trim((string)($_POST['kurz'] ?? '')));
        $beginn = trim((string)($_POST['beginn'] ?? ''));
        $gruppe = 1; // 1 -> assistent, 2 -> boss, 3 -> admin

        if ($name === '' || $kurz === '' || $beginn === '') {
            $errorMsg = 'Bitte alle Pflichtfelder ausfüllen.';
        } else {
            $mysqli = opk_db();
            $slug = ($member === '_ach') ? 'ach' : (($member === '_anae') ? 'anae' : 'uch');
            $fb = opk_fachbereich_by_slug($mysqli, $slug);
            $fachId = (int)$fb['idFachbereich'];

            // Prüfen, ob Kürzel im gewählten Fachbereich bereits vergeben ist
            $exists = false;
            if ($checkStmt = $mysqli->prepare('SELECT idUser FROM users WHERE kurz = ? AND idFachbereich = ? LIMIT 1')) {
                $checkStmt->bind_param('si', $kurz, $fachId);
                $checkStmt->execute();
                $rows = opk_stmt_fetch_all($checkStmt);
                $checkStmt->close();
                $exists = !empty($rows);
            }

            if ($exists) {
                $errorMsg = 'Dieses Login-Kürzel ist bereits vergeben. Bitte ein anderes wählen.';
            } else {
                $mysqli->begin_transaction();
                try {
                    $stmt = $mysqli->prepare('INSERT INTO users (name, kurz, idGroup, idFachbereich) VALUES (?, ?, ?, ?)');
                    if (!$stmt) {
                        throw new RuntimeException('Insert users fehlgeschlagen.');
                    }
                    $stmt->bind_param('ssii', $name, $kurz, $gruppe, $fachId);
                    $stmt->execute();
                    $idmax = (int)$mysqli->insert_id;
                    $stmt->close();

                    $inserta = $mysqli->prepare('INSERT INTO assistents (idAssistent, beginn) VALUES (?, ?)');
                    if (!$inserta) {
                        throw new RuntimeException('Insert assistents fehlgeschlagen.');
                    }
                    $inserta->bind_param('is', $idmax, $beginn);
                    $inserta->execute();
                    $inserta->close();

                    // Initiale Rotationen für diesen Fachbereich anlegen
                    if (($rotSel = $mysqli->prepare('SELECT idRotation FROM rotations WHERE idFachbereich = ?'))) {
                        $rotSel->bind_param('i', $fachId);
                        $rotSel->execute();
                        $rotRows = opk_stmt_fetch_all($rotSel);
                        $rotSel->close();
                        if (!empty($rotRows) && ($insertr = $mysqli->prepare('INSERT INTO ass_rot (idAssistent, idRotation, datum) VALUES (?, ?, NULL)'))) {
                            foreach ($rotRows as $rotRow) {
                                $idRot = (int)$rotRow['idRotation'];
                                $insertr->bind_param('ii', $idmax, $idRot);
                                $insertr->execute();
                            }
                            $insertr->close();
                        }
                    }

                    // Initiale Fortbildungen für diesen Fachbereich anlegen
                    if (($fortSel = $mysqli->prepare('SELECT idfortbildung FROM fortbildung WHERE idFachbereich = ?'))) {
                        $fortSel->bind_param('i', $fachId);
                        $fortSel->execute();
                        $fortRows = opk_stmt_fetch_all($fortSel);
                        $fortSel->close();
                        if (!empty($fortRows) && ($insertf = $mysqli->prepare('INSERT INTO ass_fort (idAssistent, idFortbildung, datum) VALUES (?, ?, NULL)'))) {
                            foreach ($fortRows as $fortRow) {
                                $idFort = (int)$fortRow['idfortbildung'];
                                $insertf->bind_param('ii', $idmax, $idFort);
                                $insertf->execute();
                            }
                            $insertf->close();
                        }
                    }

                    // Initiale Verfahren/Operationen für diesen Fachbereich anlegen
                    if (($opSel = $mysqli->prepare(
                        'SELECT o.idOperation
                         FROM operations o
                         INNER JOIN regions r ON o.idregion = r.idregion
                         WHERE r.idFachbereich = ?'
                    ))) {
                        $opSel->bind_param('i', $fachId);
                        $opSel->execute();
                        $opRows = opk_stmt_fetch_all($opSel);
                        $opSel->close();
                        if (!empty($opRows) && ($inserto = $mysqli->prepare('INSERT INTO ass_op (idAssistent, idOperation, count) VALUES (?, ?, 0)'))) {
                            foreach ($opRows as $opRow) {
                                $idOp = (int)$opRow['idOperation'];
                                $inserto->bind_param('ii', $idmax, $idOp);
                                $inserto->execute();
                            }
                            $inserto->close();
                        }
                    }

                    $mysqli->commit();
                    redirect_to('index.php?cont=login' . $member);
                } catch (Throwable $e) {
                    $mysqli->rollback();
                    error_log('Registrierungsfehler: ' . $e->getMessage());
                    $errorMsg = 'Registrierung konnte nicht gespeichert werden. Bitte später erneut versuchen.';
                }
            }
        }
    }
}
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <?php if ($errorMsg !== '') : ?>
            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
        <?php endif; ?>

        <form class="op-form-card" name="form" action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
            <?php echo csrf_field(); ?>
            <div class="mb-3">
                <label for="reg-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                <input id="reg-name" class="form-control" type="text" name="name"
                       minlength="3" maxlength="20" autofocus placeholder="Mustermann"
                       data-transform="capitalize"
                       value="<?php echo e($_POST['name'] ?? ''); ?>" required>
            </div>

            <div class="mb-3">
                <label for="reg-kurz" class="form-label fw-semibold">Login-Kürzel <span class="text-danger">*</span></label>
                <input id="reg-kurz" class="form-control" type="text" name="kurz"
                       minlength="4" maxlength="5" placeholder="XXX1" pattern=".{4,5}" title="XXX1"
                       data-transform="uppercase"
                       value="<?php echo e($_POST['kurz'] ?? ''); ?>" required>
            </div>

            <div class="mb-4">
                <label for="reg-beginn" class="form-label fw-semibold">Ausbildungsbeginn <span class="text-danger">*</span></label>
                <input id="reg-beginn" class="form-control" type="date" name="beginn"
                       min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>"
                       value="<?php echo e($_POST['beginn'] ?? ''); ?>" required>
            </div>

            <div class="d-grid gap-2">
                <button class="btn btn-success" type="submit">Speichern</button>
                <button class="btn btn-outline-danger" type="reset"
                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                <a class="btn btn-outline-secondary" href="index.php?cont=login<?php echo e($member); ?>">Zurück zum Login</a>
            </div>
        </form>
    </div>
</div>
