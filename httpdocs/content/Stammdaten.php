<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();

    if (isset($_GET['loeschen'])) {
        /* +++++ Stammdaten löschen ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
        if (secure_bearbeiten('index.php?cont=Stammdaten', ['admin'])) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
                redirect_to($extra);
            }
            if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                redirect_to($extra);
            }

            $aid = (int)$_GET['id'];
            $belongs = false;
            if ($chk = $mysqli->prepare('SELECT iduser FROM users WHERE iduser = ? AND idFachbereich = ? LIMIT 1')) {
                $chk->bind_param('ii', $aid, $fachId);
                $chk->execute();
                $chkRows = opk_stmt_fetch_all($chk);
                $chk->close();
                $belongs = !empty($chkRows);
            }
            if (!$belongs) {
                redirect_to($extra);
            }

            $mysqli->begin_transaction();
            try {
                foreach ([
                    'DELETE FROM ass_op WHERE idassistent = ?',
                    'DELETE FROM ass_fort WHERE idassistent = ?',
                    'DELETE FROM ass_rot WHERE idassistent = ?',
                    'DELETE FROM assistents WHERE idassistent = ?',
                    'DELETE FROM users WHERE iduser = ?',
                ] as $sql) {
                    $del = $mysqli->prepare($sql);
                    if ($del) {
                        $del->bind_param('i', $aid);
                        $del->execute();
                        $del->close();
                    }
                }
                $mysqli->commit();
            } catch (Throwable $e) {
                $mysqli->rollback();
                error_log('Fehler beim Löschen des Assistenten: ' . $e->getMessage());
            }

            redirect_to($extra);
        }
    } elseif (isset($_GET['bearbeiten'])) {
        /* +++++ Stammdaten bearbeiten +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
        if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
            redirect_to('index.php?cont=Stammdaten');
        }

        if (secure_bearbeiten('index.php?cont=Stammdaten', ['admin', 'user'])) {
            $errorMsg = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                if (!csrf_verify()) {
                    $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                } else {
                    $id = (int)($_POST['id'] ?? 0);
                    $name = trim((string)($_POST['name'] ?? ''));
                    $email = trim((string)($_POST['email'] ?? ''));
                    $klinik = trim((string)($_POST['klinik'] ?? ''));
                    $beginn = trim((string)($_POST['beginn'] ?? ''));
                    $facharztRaw = trim((string)($_POST['facharzt'] ?? ''));
                    $facharzt = ($facharztRaw === '') ? null : $facharztRaw;

                    $mysqli->begin_transaction();
                    try {
                        if ($stmtUser = $mysqli->prepare('UPDATE users SET name = ?, email = ?, klinik = ? WHERE idUser = ? AND idFachbereich = ?')) {
                            $stmtUser->bind_param('sssii', $name, $email, $klinik, $id, $fachId);
                            $stmtUser->execute();
                            $stmtUser->close();
                        }

                        if ($stmtAss = $mysqli->prepare('UPDATE assistents SET beginn = ?, facharzt = ? WHERE idAssistent = ?')) {
                            $stmtAss->bind_param('ssi', $beginn, $facharzt, $id);
                            $stmtAss->execute();
                            $stmtAss->close();
                        }

                        $rotRows = [];
                        if ($rotRes = $mysqli->prepare('SELECT idRotation, kurz FROM rotations WHERE idFachbereich = ?')) {
                            $rotRes->bind_param('i', $fachId);
                            $rotRes->execute();
                            $rotRows = opk_stmt_fetch_all($rotRes);
                            $rotRes->close();
                        }

                        if ($stmtRot = $mysqli->prepare('UPDATE ass_rot SET datum = ? WHERE idAssistent = ? AND idRotation = ?')) {
                            foreach ($rotRows as $r) {
                                $kurzKey = (string)$r['kurz'];
                                $rotId = (int)$r['idRotation'];
                                $valRaw = trim((string)($_POST[$kurzKey] ?? ''));
                                $datumVal = ($valRaw === '') ? null : $valRaw;
                                $stmtRot->bind_param('sii', $datumVal, $id, $rotId);
                                $stmtRot->execute();
                            }
                            $stmtRot->close();
                        }

                        $mysqli->commit();
                        redirect_to($extra);
                    } catch (Throwable $e) {
                        $mysqli->rollback();
                        error_log('Fehler beim Speichern der Stammdaten: ' . $e->getMessage());
                        $errorMsg = 'Änderungen konnten nicht gespeichert werden.';
                    }
                }
            }

            $id = (int)$_GET['id'];
            $rows = [];
            if ($stmt = $mysqli->prepare(
                'SELECT u.name, u.kurz AS kuerzel, u.email, u.klinik,
                        a.beginn, a.facharzt, r.bezeichnung, r.kurz, ar.datum
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 LEFT JOIN ass_rot ar ON a.idAssistent = ar.idAssistent
                 LEFT JOIN rotations r ON r.idRotation = ar.idRotation
                 WHERE a.idAssistent = ? AND u.idFachbereich = ?
                 ORDER BY r.idRotation'
            )) {
                $stmt->bind_param('ii', $id, $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();
            }

            $first = $rows[0] ?? [
                'name' => '',
                'kuerzel' => '',
                'email' => '',
                'klinik' => '',
                'beginn' => '',
                'facharzt' => '',
            ];
            ?>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-5">
                    <?php if ($errorMsg !== '') : ?>
                        <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                    <?php endif; ?>
                    <form class="op-form-card" name="form"
                          action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">

                        <div class="mb-3">
                            <label for="stamm-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                            <input id="stamm-name" class="form-control" type="text" name="name" maxlength="20"
                                   value="<?php echo e($first['name']); ?>" readonly required>
                        </div>

                        <div class="mb-3">
                            <label for="stamm-kuerzel" class="form-label fw-semibold">Kürzel <span class="text-danger">*</span></label>
                            <input id="stamm-kuerzel" class="form-control" type="text" name="kuerzel" maxlength="5"
                                   value="<?php echo e($first['kuerzel']); ?>" readonly required>
                        </div>

                        <div class="mb-3">
                            <label for="stamm-beginn" class="form-label fw-semibold">Ausbildungsbeginn <span class="text-danger">*</span></label>
                            <input id="stamm-beginn" class="form-control" type="date" name="beginn"
                                   value="<?php echo e($first['beginn']); ?>"
                                   min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="stamm-email" class="form-label fw-semibold">E-Mail</label>
                            <input id="stamm-email" class="form-control" type="email" name="email" maxlength="45"
                                   value="<?php echo e($first['email']); ?>" placeholder="max.muster@klinik.de"
                                   data-transform="lowercase">
                        </div>

                        <div class="mb-3">
                            <label for="stamm-klinik" class="form-label fw-semibold">Klinik</label>
                            <input id="stamm-klinik" class="form-control" type="text" name="klinik" maxlength="20"
                                   value="<?php echo e($first['klinik']); ?>" placeholder="Klinik">
                        </div>

                        <div class="mb-3">
                            <label for="stamm-facharzt" class="form-label fw-semibold">Facharzt</label>
                            <input id="stamm-facharzt" class="form-control" type="date" name="facharzt"
                                   value="<?php echo e($first['facharzt']); ?>"
                                   min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>">
                        </div>

                        <?php foreach ($rows as $idx => $rotRow) : ?>
                            <?php if (!empty($rotRow['kurz'])) : ?>
                                <div class="mb-3">
                                    <label for="rot-<?php echo $idx; ?>" class="form-label fw-semibold">
                                        <?php echo e($rotRow['bezeichnung']); ?>
                                    </label>
                                    <input id="rot-<?php echo $idx; ?>" class="form-control" type="date"
                                           name="<?php echo e($rotRow['kurz']); ?>"
                                           value="<?php echo e($rotRow['datum']); ?>"
                                           min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-success" type="submit">Speichern</button>
                            <button class="btn btn-outline-danger" type="reset"
                                    data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                            <a class="btn btn-outline-secondary" href="index.php?cont=Stammdaten">Abbrechen</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php
        }
    } elseif (isset($_GET['neu'])) {
        /* +++++ Stammdaten neu ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
        if (secure_bearbeiten('index.php?cont=Stammdaten', ['admin'])) {
            $errorMsg = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                if (!csrf_verify()) {
                    $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                } else {
                    $name = trim((string)($_POST['name'] ?? ''));
                    $vorname = trim((string)($_POST['vorname'] ?? ''));
                    $kurz = strtoupper(trim((string)($_POST['kurz'] ?? '')));
                    $email = strtolower(trim((string)($_POST['email'] ?? '')));
                    $klinik = trim((string)($_POST['klinik'] ?? ''));
                    $beginn = trim((string)($_POST['beginn'] ?? ''));
                    $facharztRaw = trim((string)($_POST['facharzt'] ?? ''));
                    $facharzt = ($facharztRaw === '') ? null : $facharztRaw;
                    $gruppe = 1; // 1 -> assistent, 2 -> boss, 3 -> admin

                    $mysqli->begin_transaction();
                    try {
                        $stmt = $mysqli->prepare(
                            'INSERT INTO users (name, vorname, kurz, email, klinik, idGroup, idFachbereich) VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        if (!$stmt) {
                            throw new RuntimeException('Insert users fehlgeschlagen.');
                        }
                        $stmt->bind_param('sssssii', $name, $vorname, $kurz, $email, $klinik, $gruppe, $fachId);
                        $stmt->execute();
                        $idmax = (int)$mysqli->insert_id;
                        $stmt->close();

                        $inserta = $mysqli->prepare(
                            'INSERT INTO assistents (idAssistent, beginn, facharzt) VALUES (?, ?, ?)'
                        );
                        if (!$inserta) {
                            throw new RuntimeException('Insert assistents fehlgeschlagen.');
                        }
                        $inserta->bind_param('iss', $idmax, $beginn, $facharzt);
                        $inserta->execute();
                        $inserta->close();

                        if ($rotSel = $mysqli->prepare('SELECT idRotation FROM rotations WHERE idFachbereich = ?')) {
                            $rotSel->bind_param('i', $fachId);
                            $rotSel->execute();
                            $rotRows = opk_stmt_fetch_all($rotSel);
                            $rotSel->close();
                            if (!empty($rotRows) && ($insertr = $mysqli->prepare('INSERT INTO ass_rot (idAssistent, idRotation, datum) VALUES (?, ?, NULL)'))) {
                                foreach ($rotRows as $r) {
                                    $idRot = (int)$r['idRotation'];
                                    $insertr->bind_param('ii', $idmax, $idRot);
                                    $insertr->execute();
                                }
                                $insertr->close();
                            }
                        }

                        if ($fortSel = $mysqli->prepare('SELECT idfortbildung FROM fortbildung WHERE idFachbereich = ?')) {
                            $fortSel->bind_param('i', $fachId);
                            $fortSel->execute();
                            $fortRows = opk_stmt_fetch_all($fortSel);
                            $fortSel->close();
                            if (!empty($fortRows) && ($insertf = $mysqli->prepare('INSERT INTO ass_fort (idAssistent, idFortbildung, datum) VALUES (?, ?, NULL)'))) {
                                foreach ($fortRows as $f) {
                                    $idFort = (int)$f['idfortbildung'];
                                    $insertf->bind_param('ii', $idmax, $idFort);
                                    $insertf->execute();
                                }
                                $insertf->close();
                            }
                        }

                        if ($opSel = $mysqli->prepare(
                            'SELECT o.idOperation
                             FROM operations o
                             INNER JOIN regions r ON o.idregion = r.idregion
                             WHERE r.idFachbereich = ?'
                        )) {
                            $opSel->bind_param('i', $fachId);
                            $opSel->execute();
                            $opRows = opk_stmt_fetch_all($opSel);
                            $opSel->close();
                            if (!empty($opRows) && ($inserto = $mysqli->prepare('INSERT INTO ass_op (idAssistent, idOperation, count) VALUES (?, ?, 0)'))) {
                                foreach ($opRows as $o) {
                                    $idOp = (int)$o['idOperation'];
                                    $inserto->bind_param('ii', $idmax, $idOp);
                                    $inserto->execute();
                                }
                                $inserto->close();
                            }
                        }

                        $mysqli->commit();
                        redirect_to($extra);
                    } catch (Throwable $e) {
                        $mysqli->rollback();
                        error_log('Fehler beim Anlegen des Assistenten: ' . $e->getMessage());
                        $errorMsg = 'Neuer Arzt in Weiterbildung konnte nicht gespeichert werden.';
                    }
                }
            }
            ?>
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-5">
                    <?php if ($errorMsg !== '') : ?>
                        <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                    <?php endif; ?>
                    <form class="op-form-card" name="form"
                          action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label for="neu-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                            <input id="neu-name" class="form-control" type="text" name="name"
                                   minlength="3" maxlength="20" autofocus placeholder="Mustermann"
                                   data-transform="capitalize" value="<?php echo e($_POST['name'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="neu-vorname" class="form-label fw-semibold">Vorname</label>
                            <input id="neu-vorname" class="form-control" type="text" name="vorname"
                                   maxlength="20" placeholder="Mustermax" data-transform="capitalize"
                                   value="<?php echo e($_POST['vorname'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="neu-kurz" class="form-label fw-semibold">Kürzel <span class="text-danger">*</span></label>
                            <input id="neu-kurz" class="form-control" type="text" name="kurz"
                                   minlength="4" maxlength="5" placeholder="XXX1" pattern=".{4,5}" title="XXX1"
                                   data-transform="uppercase" value="<?php echo e($_POST['kurz'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="neu-beginn" class="form-label fw-semibold">Ausbildungsbeginn <span class="text-danger">*</span></label>
                            <input id="neu-beginn" class="form-control" type="date" name="beginn"
                                   min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>"
                                   value="<?php echo e($_POST['beginn'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="neu-email" class="form-label fw-semibold">E-Mail <span class="text-danger">*</span></label>
                            <input id="neu-email" class="form-control" type="email" name="email"
                                   maxlength="45" placeholder="max.muster@klinik.de"
                                   data-transform="lowercase" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="neu-klinik" class="form-label fw-semibold">Klinik <span class="text-danger">*</span></label>
                            <input id="neu-klinik" class="form-control" type="text" name="klinik"
                                   maxlength="45" placeholder="Klinik" value="<?php echo e($_POST['klinik'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-4">
                            <label for="neu-facharzt" class="form-label fw-semibold">Facharzt</label>
                            <input id="neu-facharzt" class="form-control" type="date" name="facharzt"
                                   min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>"
                                   value="<?php echo e($_POST['facharzt'] ?? ''); ?>">
                        </div>

                        <div class="d-grid gap-2">
                            <button class="btn btn-success" type="submit">Speichern</button>
                            <button class="btn btn-outline-danger" type="reset"
                                    data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                            <a class="btn btn-outline-secondary" href="index.php?cont=Stammdaten">Abbrechen</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php
        }
    } else {
        /* +++++ Stammdaten Ausgabe (deterministisches PHP-Pivoting) +++++++++++++++++++++++++++++++++ */
        require_once __DIR__ . '/../includes/sort.php';

        $rotations = [];
        $allowedColumns = ['Name', 'Vorname', 'Beginn', 'Jahr', 'email', 'Klinik', 'Facharzt', 'aktualisiert'];
        if ($rotStmt = $mysqli->prepare(
            'SELECT idRotation, bezeichnung, kurz
             FROM rotations
             WHERE topten = 1 AND idFachbereich = ?
             ORDER BY idRotation'
        )) {
            $rotStmt->bind_param('i', $fachId);
            $rotStmt->execute();
            $rotRows = opk_stmt_fetch_all($rotStmt);
            $rotStmt->close();
            foreach ($rotRows as $rc) {
                $rc['idRotation'] = (int)$rc['idRotation'];
                $rotations[] = $rc;
                if (!empty($rc['kurz'])) {
                    $allowedColumns[] = (string)$rc['kurz'];
                }
            }
        }

        $sortInfo = opk_get_sort($allowedColumns, 'Name');
        $login = secure_data();
        $isAdmin = secure_content_anzeigen(['admin']);
        $canEdit = secure_content_anzeigen(['user', 'admin']);

        $doctors = [];
        $docSql = "SELECT a.idAssistent,
                          u.name AS Name,
                          u.vorname AS Vorname,
                          DATE_FORMAT(a.beginn, '%Y-%b') AS Beginn_fmt,
                          a.beginn AS Beginn_raw,
                          ((YEAR(CURDATE()) - YEAR(a.beginn)) + (RIGHT(a.beginn, 5) < RIGHT(CURDATE(), 5))) AS Jahr,
                          u.email AS email,
                          u.klinik AS Klinik,
                          DATE_FORMAT(a.facharzt, '%Y-%b') AS Facharzt_fmt,
                          a.facharzt AS Facharzt_raw,
                          DATE_FORMAT(MAX(ar.timestamp), '%Y-%b') AS aktualisiert_fmt,
                          MAX(ar.timestamp) AS aktualisiert_raw
                   FROM assistents a
                   INNER JOIN users u ON a.idAssistent = u.idUser
                   LEFT JOIN ass_rot ar ON a.idAssistent = ar.idAssistent
                   WHERE u.idFachbereich = ? {$login}
                   GROUP BY a.idAssistent, u.name, u.vorname, a.beginn, u.email, u.klinik, a.facharzt
                   ORDER BY u.name ASC";

        if ($docStmt = $mysqli->prepare($docSql)) {
            $docStmt->bind_param('i', $fachId);
            $docStmt->execute();
            $doctors = opk_stmt_fetch_all($docStmt);
            $docStmt->close();
        }

        $rotDatesFmt = [];
        $rotDatesRaw = [];
        $valSql = "SELECT ar.idAssistent, ar.idRotation,
                          DATE_FORMAT(ar.datum, '%Y-%b') AS datum_fmt,
                          ar.datum AS datum_raw
                   FROM ass_rot ar
                   INNER JOIN rotations r ON r.idRotation = ar.idRotation
                   INNER JOIN users u ON ar.idAssistent = u.idUser
                   WHERE r.topten = 1 AND r.idFachbereich = ? AND u.idFachbereich = ? {$login}";

        if ($valStmt = $mysqli->prepare($valSql)) {
            $valStmt->bind_param('ii', $fachId, $fachId);
            $valStmt->execute();
            $valRows = opk_stmt_fetch_all($valStmt);
            $valStmt->close();
            foreach ($valRows as $vr) {
                $aid = (int)$vr['idAssistent'];
                $rid = (int)$vr['idRotation'];
                $rotDatesFmt[$aid][$rid] = (string)($vr['datum_fmt'] ?? '');
                $rotDatesRaw[$aid][$rid] = (string)($vr['datum_raw'] ?? '');
            }
        }

        $sortCol = $sortInfo['column'];
        $sortDir = ($sortInfo['current_dir'] === 'DESC') ? -1 : 1;
        $sortRotId = 0;
        foreach ($rotations as $rItem) {
            if (strcasecmp((string)$rItem['kurz'], $sortCol) === 0) {
                $sortRotId = (int)$rItem['idRotation'];
                break;
            }
        }

        usort($doctors, function (array $a, array $b) use ($sortCol, $sortDir, $sortRotId, $rotDatesRaw): int {
            if ($sortRotId > 0) {
                $da = (string)($rotDatesRaw[(int)$a['idAssistent']][$sortRotId] ?? '');
                $db = (string)($rotDatesRaw[(int)$b['idAssistent']][$sortRotId] ?? '');
                return strcmp($da, $db) * $sortDir;
            }
            if ($sortCol === 'Jahr') {
                return (((int)$a['Jahr']) <=> ((int)$b['Jahr'])) * $sortDir;
            }
            if ($sortCol === 'Beginn') {
                return strcmp((string)($a['Beginn_raw'] ?? ''), (string)($b['Beginn_raw'] ?? '')) * $sortDir;
            }
            if ($sortCol === 'Facharzt') {
                return strcmp((string)($a['Facharzt_raw'] ?? ''), (string)($b['Facharzt_raw'] ?? '')) * $sortDir;
            }
            if ($sortCol === 'aktualisiert') {
                return strcmp((string)($a['aktualisiert_raw'] ?? ''), (string)($b['aktualisiert_raw'] ?? '')) * $sortDir;
            }
            if (in_array($sortCol, ['Vorname', 'email', 'Klinik'], true)) {
                return strcasecmp((string)($a[$sortCol] ?? ''), (string)($b[$sortCol] ?? '')) * $sortDir;
            }
            return strcasecmp((string)$a['Name'], (string)$b['Name']) * $sortDir;
        });

        echo '<div class="table-responsive op-table-wrap">';
        echo '<table class="table op-table op-table-sticky-col table-hover align-middle">';
        echo '<thead><tr>';

        foreach (['Name', 'Vorname', 'Beginn', 'Jahr', 'email', 'Klinik', 'Facharzt'] as $fixedCol) {
            $arrow = ($sortInfo['column'] === $fixedCol)
                ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                : '';
            echo '<th><a href="index.php?cont=Stammdaten&spalte=' . rawurlencode($fixedCol)
                . '&sort=' . e($sortInfo['next_dir']) . '">' . e($fixedCol . $arrow) . '</a></th>';
        }

        foreach ($rotations as $rot) {
            $colName = (string)$rot['kurz'];
            $title = (string)($rot['bezeichnung'] ?? '');
            $arrow = ($sortInfo['column'] === $colName)
                ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                : '';
            echo '<th><a href="index.php?cont=Stammdaten&spalte=' . rawurlencode($colName)
                . '&sort=' . e($sortInfo['next_dir']) . '" title="' . e($title) . '">'
                . e($colName . $arrow) . '</a></th>';
        }

        $lastArrow = ($sortInfo['column'] === 'aktualisiert')
            ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
            : '';
        echo '<th><a href="index.php?cont=Stammdaten&spalte=aktualisiert'
            . '&sort=' . e($sortInfo['next_dir']) . '">' . e('aktualisiert' . $lastArrow) . '</a></th>';
        if ($canEdit) {
            echo '<th class="no-print">Aktionen</th>';
        }
        echo '</tr></thead>';

        echo '<tbody>';
        foreach ($doctors as $doc) {
            $assId = (int)$doc['idAssistent'];
            echo '<tr>';
            echo '<td><a href="index.php?cont=Auswahl&id=' . $assId . '">' . e($doc['Name']) . '</a></td>';
            echo '<td>' . e($doc['Vorname'] ?? '') . '</td>';
            echo '<td>' . e($doc['Beginn_fmt'] ?? '') . '</td>';
            echo '<td>' . e($doc['Jahr']) . '</td>';
            echo '<td>' . e($doc['email'] ?? '') . '</td>';
            echo '<td>' . e($doc['Klinik'] ?? '') . '</td>';
            echo '<td>' . e($doc['Facharzt_fmt'] ?? '') . '</td>';

            foreach ($rotations as $rot) {
                $rid = (int)$rot['idRotation'];
                echo '<td>' . e($rotDatesFmt[$assId][$rid] ?? '') . '</td>';
            }

            echo '<td>' . e($doc['aktualisiert_fmt'] ?? '') . '</td>';
            if ($canEdit) {
                echo '<td class="text-nowrap no-print">';
                if (secure_links($assId, ['user', 'admin'])) {
                    echo '<a href="index.php?cont=Stammdaten&bearbeiten&id=' . $assId . '" '
                        . 'class="btn btn-sm btn-success me-1">bearbeiten</a>';
                }
                if (secure_links($assId, ['admin'])) {
                    echo '<form method="post" action="index.php?cont=Stammdaten&loeschen&id=' . $assId . '" '
                        . 'class="d-inline" data-confirm="Sicher löschen?">';
                    echo csrf_field();
                    echo '<button type="submit" class="btn btn-sm btn-danger">löschen</button>';
                    echo '</form>';
                }
                echo '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
        echo '</div>';

        if ($isAdmin) {
            echo '<div class="mt-3 no-print">';
            echo '<a href="index.php?cont=Stammdaten&neu" data-confirm="Neuer Eintrag?" '
                . 'class="btn btn-info text-white btn-sm">neuer Arzt in Weiterbildung</a>';
            echo '</div>';
        }
    }
}
