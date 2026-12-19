<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();
    $katalogLabel = (string)($_SESSION['katalog_label'] ?? 'Operationen');
    $regionLabel = (string)($_SESSION['region_label'] ?? 'OP-Regionen');
    $errorMsg = '';
    $successMsg = '';

    if (!function_exists('opk_sync_region_countfa')) {
        function opk_sync_region_countfa(mysqli $mysqli, int $regionId): void
        {
            if ($syncStmt = $mysqli->prepare(
                'UPDATE regions SET countFA = (SELECT COALESCE(SUM(countFA), 0) FROM operations WHERE idRegion = ?) WHERE idRegion = ?'
            )) {
                $syncStmt->bind_param('ii', $regionId, $regionId);
                $syncStmt->execute();
                $syncStmt->close();
            }
        }
    }

    if (!function_exists('opk_sync_all_regions_countfa')) {
        function opk_sync_all_regions_countfa(mysqli $mysqli, int $fachId): void
        {
            if ($syncStmt = $mysqli->prepare(
                'UPDATE regions r SET r.countFA = (SELECT COALESCE(SUM(o.countFA), 0) FROM operations o WHERE o.idregion = r.idregion) WHERE r.idFachbereich = ?'
            )) {
                $syncStmt->bind_param('i', $fachId);
                $syncStmt->execute();
                $syncStmt->close();
            }
        }
    }

    /* +++++ User ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
    if (isset($_GET['user'])) {
        if (isset($_GET['loeschen'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
                    redirect_to($extra);
                }
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $uid = (int)$_GET['id'];
                if ($stmt = $mysqli->prepare('DELETE FROM users WHERE iduser = ? AND idFachbereich = ?')) {
                    $stmt->bind_param('ii', $uid, $fachId);
                    $stmt->execute();
                    $stmt->close();
                }
                redirect_to($extra);
            }
        } elseif (isset($_GET['bearbeiten'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $id = (int)$_GET['id'];

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $postId = (int)($_POST['id'] ?? 0);
                        $name = trim((string)($_POST['name'] ?? ''));
                        $kuerzel = strtoupper(trim((string)($_POST['kuerzel'] ?? '')));
                        if ($stmt = $mysqli->prepare('UPDATE users SET name = ?, kurz = ? WHERE idUser = ? AND idFachbereich = ?')) {
                            $stmt->bind_param('ssii', $name, $kuerzel, $postId, $fachId);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }

                $name = '';
                $kuerzel = '';
                if ($stmt = $mysqli->prepare('SELECT name, kurz FROM users WHERE idUser = ? AND idFachbereich = ?')) {
                    $stmt->bind_param('ii', $id, $fachId);
                    $stmt->execute();
                    $rows = opk_stmt_fetch_all($stmt);
                    $stmt->close();
                    if (!empty($rows)) {
                        $name = (string)$rows[0]['name'];
                        $kuerzel = (string)$rows[0]['kurz'];
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">

                            <div class="mb-3">
                                <label for="adm-user-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                                <input id="adm-user-name" class="form-control" type="text" name="name"
                                       maxlength="20" value="<?php echo e($name); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-user-kurz" class="form-label fw-semibold">Kürzel <span class="text-danger">*</span></label>
                                <input id="adm-user-kurz" class="form-control" type="text" name="kuerzel"
                                       maxlength="5" value="<?php echo e($kuerzel); ?>" data-transform="uppercase" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        } elseif (isset($_GET['neu'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $name = trim((string)($_POST['name'] ?? ''));
                        $kurz = strtoupper(trim((string)($_POST['kurz'] ?? '')));
                        $gruppe = 2; // 1 -> assistent, 2 -> boss, 3 -> admin
                        if ($stmt = $mysqli->prepare('INSERT INTO users (name, kurz, idGroup, idFachbereich) VALUES (?, ?, ?, ?)')) {
                            $stmt->bind_param('ssii', $name, $kurz, $gruppe, $fachId);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="adm-un-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                                <input id="adm-un-name" class="form-control" type="text" name="name"
                                       minlength="3" maxlength="20" autofocus placeholder="Mustermann"
                                       data-transform="capitalize" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-un-kurz" class="form-label fw-semibold">Kürzel <span class="text-danger">*</span></label>
                                <input id="adm-un-kurz" class="form-control" type="text" name="kurz"
                                       minlength="4" maxlength="5" placeholder="XXX1" pattern=".{4,5}" title="XXX1"
                                       data-transform="uppercase" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        }
    }

    /* +++++ Fortbildungen +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
    if (isset($_GET['Fortbildungen'])) {
        if (isset($_GET['loeschen'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
                    redirect_to($extra);
                }
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $fid = (int)$_GET['id'];
                $mysqli->begin_transaction();
                try {
                    if ($chk = $mysqli->prepare('SELECT idfortbildung FROM fortbildung WHERE idfortbildung = ? AND idFachbereich = ? LIMIT 1')) {
                        $chk->bind_param('ii', $fid, $fachId);
                        $chk->execute();
                        $chkRows = opk_stmt_fetch_all($chk);
                        $chk->close();
                        if (!empty($chkRows)) {
                            if ($assfort = $mysqli->prepare('DELETE FROM ass_fort WHERE idfortbildung = ?')) {
                                $assfort->bind_param('i', $fid);
                                $assfort->execute();
                                $assfort->close();
                            }
                            if ($stmt = $mysqli->prepare('DELETE FROM fortbildung WHERE idfortbildung = ? AND idFachbereich = ?')) {
                                $stmt->bind_param('ii', $fid, $fachId);
                                $stmt->execute();
                                $stmt->close();
                            }
                        }
                    }
                    $mysqli->commit();
                } catch (Throwable $e) {
                    $mysqli->rollback();
                    error_log('Fehler beim Löschen Fortbildung: ' . $e->getMessage());
                }
                redirect_to($extra);
            }
        } elseif (isset($_GET['neu'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $facharztkatalog = trim((string)($_POST['katalog'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 0);

                        $mysqli->begin_transaction();
                        try {
                            $stmt = $mysqli->prepare('INSERT INTO fortbildung (idFachbereich, bezeichnung, kurz, facharztkatalog, topten) VALUES (?, ?, ?, ?, ?)');
                            if (!$stmt) {
                                throw new RuntimeException('Insert fortbildung fehlgeschlagen.');
                            }
                            $stmt->bind_param('isssi', $fachId, $bezeichnung, $kurz, $facharztkatalog, $topten);
                            $stmt->execute();
                            $idmax = (int)$mysqli->insert_id;
                            $stmt->close();

                            if ($assSel = $mysqli->prepare(
                                'SELECT a.idAssistent
                                 FROM assistents a
                                 INNER JOIN users u ON a.idAssistent = u.idUser
                                 WHERE u.idFachbereich = ?'
                            )) {
                                $assSel->bind_param('i', $fachId);
                                $assSel->execute();
                                $assRows = opk_stmt_fetch_all($assSel);
                                $assSel->close();
                                if (!empty($assRows) && ($insertf = $mysqli->prepare('INSERT INTO ass_fort (idAssistent, idFortbildung, datum) VALUES (?, ?, NULL)'))) {
                                    foreach ($assRows as $a) {
                                        $assId = (int)$a['idAssistent'];
                                        $insertf->bind_param('ii', $assId, $idmax);
                                        $insertf->execute();
                                    }
                                    $insertf->close();
                                }
                            }
                            $mysqli->commit();
                            redirect_to($extra);
                        } catch (Throwable $e) {
                            $mysqli->rollback();
                            error_log('Fehler Fortbildung neu: ' . $e->getMessage());
                            $errorMsg = 'Fortbildung konnte nicht angelegt werden.';
                        }
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="adm-fn-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-fn-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="45" data-transform="capitalize" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-fn-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-fn-kurz" class="form-control" type="text" name="kurz"
                                       minlength="3" maxlength="10" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-fn-kat" class="form-label fw-semibold">Facharztkatalog <span class="text-danger">*</span></label>
                                <input id="adm-fn-kat" class="form-control" type="text" name="katalog"
                                       minlength="5" maxlength="80" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-fn-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-fn-top" class="form-select" name="topten" required>
                                    <option value="1">ja</option>
                                    <option value="0">nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        } elseif (isset($_GET['bearbeiten'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $id = (int)$_GET['id'];

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $postId = (int)($_POST['id'] ?? 0);
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $facharztkatalog = trim((string)($_POST['katalog'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 0);

                        if ($stmt = $mysqli->prepare('UPDATE fortbildung SET bezeichnung = ?, kurz = ?, facharztkatalog = ?, topten = ? WHERE idFortbildung = ? AND idFachbereich = ?')) {
                            $stmt->bind_param('sssiii', $bezeichnung, $kurz, $facharztkatalog, $topten, $postId, $fachId);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }

                $bezeichnung = '';
                $facharztkatalog = '';
                $kurz = '';
                $topten = 0;
                if ($stmt = $mysqli->prepare('SELECT bezeichnung, facharztkatalog, kurz, topten FROM fortbildung WHERE idFortbildung = ? AND idFachbereich = ?')) {
                    $stmt->bind_param('ii', $id, $fachId);
                    $stmt->execute();
                    $rows = opk_stmt_fetch_all($stmt);
                    $stmt->close();
                    if (!empty($rows)) {
                        $bezeichnung = (string)$rows[0]['bezeichnung'];
                        $facharztkatalog = (string)$rows[0]['facharztkatalog'];
                        $kurz = (string)$rows[0]['kurz'];
                        $topten = (int)$rows[0]['topten'];
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">

                            <div class="mb-3">
                                <label for="adm-fb-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-fb-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="45" value="<?php echo e($bezeichnung); ?>"
                                       data-transform="capitalize" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-fb-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-fb-kurz" class="form-control" type="text" name="kurz"
                                       minlength="3" maxlength="10" value="<?php echo e($kurz); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-fb-kat" class="form-label fw-semibold">Facharztkatalog <span class="text-danger">*</span></label>
                                <input id="adm-fb-kat" class="form-control" type="text" name="katalog"
                                       minlength="5" maxlength="80" value="<?php echo e($facharztkatalog); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-fb-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-fb-top" class="form-select" name="topten" required>
                                    <option value="1" <?php echo ($topten === 1) ? 'selected' : ''; ?>>ja</option>
                                    <option value="0" <?php echo ($topten === 0) ? 'selected' : ''; ?>>nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        }
    }

    /* +++++ Operationen (Regionen) ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
    if (isset($_GET['Operationen'])) {
        if (isset($_GET['neu'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 1);

                        if ($stmt = $mysqli->prepare('INSERT INTO regions (idFachbereich, bezeichnung, kurz, countFA, topten) VALUES (?, ?, ?, 0, ?)')) {
                            $stmt->bind_param('issi', $fachId, $bezeichnung, $kurz, $topten);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="adm-opn-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-opn-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="80" value="<?php echo e($_POST['bezeichnung'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-opn-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-opn-kurz" class="form-control" type="text" name="kurz"
                                       minlength="2" maxlength="20" value="<?php echo e($_POST['kurz'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-opn-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-opn-top" class="form-select" name="topten" required>
                                    <option value="1" selected>ja</option>
                                    <option value="0">nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        } elseif (isset($_GET['bearbeiten'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $id = (int)$_GET['id'];

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $postId = (int)($_POST['id'] ?? 0);
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 0);

                        if ($stmt = $mysqli->prepare('UPDATE regions SET bezeichnung = ?, kurz = ?, topten = ? WHERE idRegion = ? AND idFachbereich = ?')) {
                            $stmt->bind_param('ssiii', $bezeichnung, $kurz, $topten, $postId, $fachId);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }

                $bezeichnung = '';
                $kurz = '';
                $topten = 0;
                if ($stmt = $mysqli->prepare('SELECT bezeichnung, kurz, topten FROM regions WHERE idRegion = ? AND idFachbereich = ?')) {
                    $stmt->bind_param('ii', $id, $fachId);
                    $stmt->execute();
                    $rows = opk_stmt_fetch_all($stmt);
                    $stmt->close();
                    if (!empty($rows)) {
                        $bezeichnung = (string)$rows[0]['bezeichnung'];
                        $kurz = (string)$rows[0]['kurz'];
                        $topten = (int)$rows[0]['topten'];
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">

                            <div class="mb-3">
                                <label for="adm-op-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-op-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="45" value="<?php echo e($bezeichnung); ?>"
                                       data-transform="capitalize" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-op-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-op-kurz" class="form-control" type="text" name="kurz"
                                       minlength="3" maxlength="10" value="<?php echo e($kurz); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-op-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-op-top" class="form-select" name="topten" required>
                                    <option value="1" <?php echo ($topten === 1) ? 'selected' : ''; ?>>ja</option>
                                    <option value="0" <?php echo ($topten === 0) ? 'selected' : ''; ?>>nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        }
    }

    /* +++++ OP-Katalog & Richtzahlen (countFA) ++++++++++++++++++++++++++++++++++++++++++++++++++++ */
    if (isset($_GET['OpKatalog'])) {
        if (secure_bearbeiten('index.php?cont=Administration&OpKatalog', ['admin'])) {
            $allRegions = [];
            if ($resReg = $mysqli->prepare('SELECT idregion, bezeichnung, kurz, countFA FROM regions WHERE idFachbereich = ? ORDER BY idregion')) {
                $resReg->bind_param('i', $fachId);
                $resReg->execute();
                $allRegions = opk_stmt_fetch_all($resReg);
                $resReg->close();
            }

            $allCategories = [];
            if ($resCat = $mysqli->prepare('SELECT idcategory, bezeichnung FROM categories WHERE idFachbereich = ? ORDER BY idcategory')) {
                $resCat->bind_param('i', $fachId);
                $resCat->execute();
                $allCategories = opk_stmt_fetch_all($resCat);
                $resCat->close();
            }

            if (isset($_GET['loeschen'])) {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
                    redirect_to($extra);
                }
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $oid = (int)$_GET['id'];
                $oldRegId = 0;

                if ($sel = $mysqli->prepare(
                    'SELECT o.idregion
                     FROM operations o
                     INNER JOIN regions r ON o.idregion = r.idregion
                     WHERE o.idoperation = ? AND r.idFachbereich = ?
                     LIMIT 1'
                )) {
                    $sel->bind_param('ii', $oid, $fachId);
                    $sel->execute();
                    $selRows = opk_stmt_fetch_all($sel);
                    $sel->close();
                    if (!empty($selRows)) {
                        $oldRegId = (int)$selRows[0]['idregion'];
                    }
                }
                if ($oldRegId <= 0) {
                    redirect_to($extra);
                }

                $mysqli->begin_transaction();
                try {
                    if ($delAss = $mysqli->prepare('DELETE FROM ass_op WHERE idoperation = ?')) {
                        $delAss->bind_param('i', $oid);
                        $delAss->execute();
                        $delAss->close();
                    }
                    if ($delOp = $mysqli->prepare('DELETE FROM operations WHERE idoperation = ?')) {
                        $delOp->bind_param('i', $oid);
                        $delOp->execute();
                        $delOp->close();
                    }
                    if ($oldRegId > 0) {
                        opk_sync_region_countfa($mysqli, $oldRegId);
                    }
                    $mysqli->commit();
                } catch (Throwable $e) {
                    $mysqli->rollback();
                    error_log('Fehler beim Löschen Operation: ' . $e->getMessage());
                }
                redirect_to($extra);
            } elseif (isset($_GET['neu'])) {
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $idregion = (int)($_POST['idregion'] ?? 0);
                        $idcategory = (int)($_POST['idcategory'] ?? 0);
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $facharztkatalog = trim((string)($_POST['facharztkatalog'] ?? ''));
                        $countFA = max(0, min(9999, (int)($_POST['countFA'] ?? 0)));

                        $validRegIds = array_map(static function (array $r): int { return (int)$r['idregion']; }, $allRegions);
                        $validCatIds = array_map(static function (array $c): int { return (int)$c['idcategory']; }, $allCategories);

                        if (!in_array($idregion, $validRegIds, true) || !in_array($idcategory, $validCatIds, true) || $bezeichnung === '' || $kurz === '' || $facharztkatalog === '') {
                            $errorMsg = 'Bitte alle Pflichtfelder korrekt ausfüllen.';
                        } else {
                            $mysqli->begin_transaction();
                            try {
                                $stmt = $mysqli->prepare(
                                    'INSERT INTO operations (idregion, idcategory, bezeichnung, kurz, facharztkatalog, countFA, topten)
                                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                                );
                                if (!$stmt) {
                                    throw new RuntimeException('Insert operations fehlgeschlagen.');
                                }
                                $stmt->bind_param('iisssi', $idregion, $idcategory, $bezeichnung, $kurz, $facharztkatalog, $countFA);
                                $stmt->execute();
                                $newOpId = (int)$mysqli->insert_id;
                                $stmt->close();

                                if ($assSel = $mysqli->prepare(
                                    'SELECT a.idAssistent
                                     FROM assistents a
                                     INNER JOIN users u ON a.idAssistent = u.idUser
                                     WHERE u.idFachbereich = ?'
                                )) {
                                    $assSel->bind_param('i', $fachId);
                                    $assSel->execute();
                                    $assRows = opk_stmt_fetch_all($assSel);
                                    $assSel->close();
                                    if (!empty($assRows) && ($inserto = $mysqli->prepare('INSERT INTO ass_op (idAssistent, idoperation, count) VALUES (?, ?, 0)'))) {
                                        foreach ($assRows as $a) {
                                            $assId = (int)$a['idAssistent'];
                                            $inserto->bind_param('ii', $assId, $newOpId);
                                            $inserto->execute();
                                        }
                                        $inserto->close();
                                    }
                                }

                                opk_sync_region_countfa($mysqli, $idregion);
                                $mysqli->commit();
                                redirect_to($extra);
                            } catch (Throwable $e) {
                                $mysqli->rollback();
                                error_log('Fehler Operation neu: ' . $e->getMessage());
                                $errorMsg = 'Operation konnte nicht angelegt werden (prüfen Sie ggf. die Eindeutigkeit der Kurzbezeichnung).';
                            }
                        }
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-8 col-lg-6">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php?cont=Administration&OpKatalog&neu'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="opk-n-reg" class="form-label fw-semibold">Region / Bereich <span class="text-danger">*</span></label>
                                <select id="opk-n-reg" class="form-select" name="idregion" required>
                                    <?php foreach ($allRegions as $r) : ?>
                                        <option value="<?php echo (int)$r['idregion']; ?>" <?php echo ((int)($_POST['idregion'] ?? 0) === (int)$r['idregion']) ? 'selected' : ''; ?>>
                                            <?php echo e($r['bezeichnung']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="opk-n-cat" class="form-label fw-semibold">Kategorie <span class="text-danger">*</span></label>
                                <select id="opk-n-cat" class="form-select" name="idcategory" required>
                                    <?php foreach ($allCategories as $c) : ?>
                                        <option value="<?php echo (int)$c['idcategory']; ?>" <?php echo ((int)($_POST['idcategory'] ?? 0) === (int)$c['idcategory']) ? 'selected' : ''; ?>>
                                            <?php echo e($c['bezeichnung']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="opk-n-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="opk-n-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="2" maxlength="80" value="<?php echo e($_POST['bezeichnung'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="opk-n-kurz" class="form-label fw-semibold">Kurzbezeichnung (ASCII) <span class="text-danger">*</span></label>
                                <input id="opk-n-kurz" class="form-control" type="text" name="kurz"
                                       minlength="2" maxlength="20" pattern="[A-Za-z0-9_]+"
                                       title="Nur Buchstaben, Ziffern und Unterstrich"
                                       value="<?php echo e($_POST['kurz'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="opk-n-kat" class="form-label fw-semibold">Beschreibung / Facharztkatalog <span class="text-danger">*</span></label>
                                <input id="opk-n-kat" class="form-control" type="text" name="facharztkatalog"
                                       minlength="3" maxlength="160" value="<?php echo e($_POST['facharztkatalog'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="opk-n-fa" class="form-label fw-semibold">Richtzahl (Soll) <span class="text-danger">*</span></label>
                                <input id="opk-n-fa" class="form-control" type="number" name="countFA"
                                       min="0" max="9999" value="<?php echo e($_POST['countFA'] ?? '10'); ?>" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Operation anlegen</button>
                                <a class="btn btn-outline-secondary" href="index.php?cont=Administration&OpKatalog">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            } elseif (isset($_GET['bearbeiten'])) {
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $oid = (int)$_GET['id'];

                $existing = null;
                if ($sel = $mysqli->prepare(
                    'SELECT o.idoperation, o.idregion, o.idcategory, o.bezeichnung, o.kurz, o.facharztkatalog, o.countFA
                     FROM operations o
                     INNER JOIN regions r ON o.idregion = r.idregion
                     WHERE o.idoperation = ? AND r.idFachbereich = ?
                     LIMIT 1'
                )) {
                    $sel->bind_param('ii', $oid, $fachId);
                    $sel->execute();
                    $selRows = opk_stmt_fetch_all($sel);
                    $sel->close();
                    if (!empty($selRows)) {
                        $existing = $selRows[0];
                    }
                }
                if (!$existing) {
                    redirect_to($extra);
                }

                $oldRegId = (int)$existing['idregion'];

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $postId = (int)($_POST['id'] ?? $oid);
                        $idregion = (int)($_POST['idregion'] ?? $oldRegId);
                        $idcategory = (int)($_POST['idcategory'] ?? (int)$existing['idcategory']);
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $facharztkatalog = trim((string)($_POST['facharztkatalog'] ?? ''));
                        $countFA = max(0, min(9999, (int)($_POST['countFA'] ?? 0)));

                        $validRegIds = array_map(static function (array $r): int { return (int)$r['idregion']; }, $allRegions);
                        $validCatIds = array_map(static function (array $c): int { return (int)$c['idcategory']; }, $allCategories);
                        if (!in_array($idregion, $validRegIds, true) || !in_array($idcategory, $validCatIds, true)) {
                            $errorMsg = 'Ungültiger Bereich oder Kategorie.';
                        } else {
                            $mysqli->begin_transaction();
                            try {
                                if ($upd = $mysqli->prepare(
                                    'UPDATE operations
                                     SET idregion = ?, idcategory = ?, bezeichnung = ?, kurz = ?, facharztkatalog = ?, countFA = ?
                                     WHERE idoperation = ?'
                                )) {
                                    $upd->bind_param('iisssii', $idregion, $idcategory, $bezeichnung, $kurz, $facharztkatalog, $countFA, $postId);
                                    $upd->execute();
                                    $upd->close();
                                }
                                opk_sync_region_countfa($mysqli, $oldRegId);
                                if ($idregion !== $oldRegId) {
                                    opk_sync_region_countfa($mysqli, $idregion);
                                }
                                $mysqli->commit();
                                redirect_to($extra);
                            } catch (Throwable $e) {
                                $mysqli->rollback();
                                error_log('Fehler Operation bearbeiten: ' . $e->getMessage());
                                $errorMsg = 'Änderungen konnten nicht gespeichert werden.';
                            }
                        }
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-8 col-lg-6">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php?cont=Administration&OpKatalog'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $oid; ?>">

                            <div class="mb-3">
                                <label for="opk-b-reg" class="form-label fw-semibold">Region / Bereich <span class="text-danger">*</span></label>
                                <select id="opk-b-reg" class="form-select" name="idregion" required>
                                    <?php foreach ($allRegions as $r) : ?>
                                        <option value="<?php echo (int)$r['idregion']; ?>" <?php echo ((int)$existing['idregion'] === (int)$r['idregion']) ? 'selected' : ''; ?>>
                                            <?php echo e($r['bezeichnung']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="opk-b-cat" class="form-label fw-semibold">Kategorie <span class="text-danger">*</span></label>
                                <select id="opk-b-cat" class="form-select" name="idcategory" required>
                                    <?php foreach ($allCategories as $c) : ?>
                                        <option value="<?php echo (int)$c['idcategory']; ?>" <?php echo ((int)$existing['idcategory'] === (int)$c['idcategory']) ? 'selected' : ''; ?>>
                                            <?php echo e($c['bezeichnung']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="opk-b-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="opk-b-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="2" maxlength="80" value="<?php echo e($existing['bezeichnung']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="opk-b-kurz" class="form-label fw-semibold">Kurzbezeichnung (ASCII) <span class="text-danger">*</span></label>
                                <input id="opk-b-kurz" class="form-control" type="text" name="kurz"
                                       minlength="2" maxlength="20" pattern="[A-Za-z0-9_]+"
                                       title="Nur Buchstaben, Ziffern und Unterstrich"
                                       value="<?php echo e($existing['kurz']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="opk-b-kat" class="form-label fw-semibold">Beschreibung / Facharztkatalog <span class="text-danger">*</span></label>
                                <input id="opk-b-kat" class="form-control" type="text" name="facharztkatalog"
                                       minlength="3" maxlength="160" value="<?php echo e($existing['facharztkatalog']); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="opk-b-fa" class="form-label fw-semibold">Richtzahl (Soll) <span class="text-danger">*</span></label>
                                <input id="opk-b-fa" class="form-control" type="number" name="countFA"
                                       min="0" max="9999" value="<?php echo e($existing['countFA']); ?>" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <a class="btn btn-outline-secondary" href="index.php?cont=Administration&OpKatalog">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            } else {
                // Bulk-Speichern der Richtzahlen (countFA)
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_save_countfa'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte erneut versuchen.';
                    } elseif (isset($_POST['countFA']) && is_array($_POST['countFA'])) {
                        $mysqli->begin_transaction();
                        try {
                            if ($upd = $mysqli->prepare(
                                'UPDATE operations o
                                 INNER JOIN regions r ON o.idregion = r.idregion
                                 SET o.countFA = ?
                                 WHERE o.idoperation = ? AND r.idFachbereich = ?'
                            )) {
                                foreach ($_POST['countFA'] as $opKey => $valRaw) {
                                    if (!is_numeric($opKey)) {
                                        continue;
                                    }
                                    $opId = (int)$opKey;
                                    $newCountFa = max(0, min(9999, (int)$valRaw));
                                    $upd->bind_param('iii', $newCountFa, $opId, $fachId);
                                    $upd->execute();
                                }
                                $upd->close();
                            }
                            opk_sync_all_regions_countfa($mysqli, $fachId);
                            $mysqli->commit();
                            $successMsg = 'Richtzahlen wurden erfolgreich aktualisiert.';
                        } catch (Throwable $e) {
                            $mysqli->rollback();
                            error_log('Fehler Bulk-Update countFA: ' . $e->getMessage());
                            $errorMsg = 'Richtzahlen konnten nicht gespeichert werden.';
                        }
                    }
                }

                $filterRegion = (isset($_GET['region']) && is_numeric($_GET['region'])) ? (int)$_GET['region'] : 0;
                $opRows = [];
                $sqlOps = 'SELECT o.idoperation, o.idregion, r.bezeichnung AS region_name,
                                  o.bezeichnung, o.kurz, o.facharztkatalog, o.countFA
                           FROM operations o
                           INNER JOIN regions r ON o.idregion = r.idregion
                           WHERE r.idFachbereich = ?';
                if ($filterRegion > 0) {
                    $sqlOps .= ' AND o.idregion = ?';
                }
                $sqlOps .= ' ORDER BY r.idregion, o.idoperation';

                if ($stmtOps = $mysqli->prepare($sqlOps)) {
                    if ($filterRegion > 0) {
                        $stmtOps->bind_param('ii', $fachId, $filterRegion);
                    } else {
                        $stmtOps->bind_param('i', $fachId);
                    }
                    $stmtOps->execute();
                    $opRows = opk_stmt_fetch_all($stmtOps);
                    $stmtOps->close();
                }

                $totalSoll = 0;
                foreach ($opRows as $rowItem) {
                    $totalSoll += (int)($rowItem['countFA'] ?? 0);
                }
                ?>
                <?php if ($errorMsg !== '') : ?>
                    <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                <?php endif; ?>
                <?php if ($successMsg !== '') : ?>
                    <div class="alert alert-success mb-3" role="alert"><?php echo e($successMsg); ?></div>
                <?php endif; ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
                    <form method="get" action="index.php" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="cont" value="Administration">
                        <input type="hidden" name="OpKatalog" value="">
                        <label for="filter-region" class="form-label mb-0 fw-semibold small text-nowrap">Bereich:</label>
                        <select id="filter-region" name="region" class="form-select form-select-sm" style="min-width: 220px;">
                            <option value="0">Alle Bereiche (<?php echo $totalSoll; ?> Soll)</option>
                            <?php foreach ($allRegions as $r) : ?>
                                <option value="<?php echo (int)$r['idregion']; ?>" <?php echo ($filterRegion === (int)$r['idregion']) ? 'selected' : ''; ?>>
                                    <?php echo e($r['bezeichnung']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Filtern</button>
                    </form>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" form="bulk-countfa-form" class="btn btn-success btn-sm">
                            Alle Richtzahlen speichern
                        </button>
                        <a href="index.php?cont=Administration&OpKatalog&neu" class="btn btn-primary btn-sm">
                            + Neue Operation
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary btn-sm">Zurück zu Home</a>
                    </div>
                </div>

                <form id="bulk-countfa-form" method="post"
                      action="index.php?cont=Administration&OpKatalog<?php echo $filterRegion > 0 ? '&region=' . $filterRegion : ''; ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="bulk_save_countfa" value="1">
                </form>

                <div class="table-responsive op-table-wrap">
                    <table class="table op-table table-hover align-middle">
                        <thead>
                        <tr>
                            <th class="text-start">Region</th>
                            <th class="text-start">Bezeichnung</th>
                            <th>Kurz</th>
                            <th class="text-start op-wrap-cell">Facharztkatalog</th>
                            <th>Richtzahl (Soll)</th>
                            <th class="text-end no-print">Aktionen</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($opRows as $opRow) :
                            $oid = (int)$opRow['idoperation'];
                            $regCls = op_region_class($opRow['idregion']);
                            ?>
                            <tr>
                                <td class="text-start <?php echo e($regCls); ?>"><?php echo e($opRow['region_name']); ?></td>
                                <td class="text-start fw-semibold"><?php echo e($opRow['bezeichnung']); ?></td>
                                <td><code><?php echo e($opRow['kurz']); ?></code></td>
                                <td class="text-start op-wrap-cell small"><?php echo e($opRow['facharztkatalog']); ?></td>
                                <td>
                                    <input type="number" form="bulk-countfa-form"
                                           name="countFA[<?php echo $oid; ?>]"
                                           min="0" max="9999"
                                           value="<?php echo (int)$opRow['countFA']; ?>"
                                           class="form-control form-control-sm text-center mx-auto"
                                           style="width: 85px;">
                                </td>
                                <td class="text-end text-nowrap no-print">
                                    <a href="index.php?cont=Administration&OpKatalog&bearbeiten&id=<?php echo $oid; ?>"
                                       class="btn btn-sm btn-success me-1">bearbeiten</a>
                                    <form method="post" action="index.php?cont=Administration&OpKatalog&loeschen&id=<?php echo $oid; ?>"
                                          class="d-inline" data-confirm="Operation wirklich löschen? (zugehörige Arzt-Zähler werden ebenfalls entfernt)">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-sm btn-danger">löschen</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Summe Richtzahlen (angezeigte Bereiche):</th>
                            <th class="text-center"><?php echo $totalSoll; ?></th>
                            <th class="no-print"></th>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-3 no-print">
                    <button type="submit" form="bulk-countfa-form" class="btn btn-success btn-sm">
                        Alle Richtzahlen speichern
                    </button>
                    <a href="index.php?cont=Administration&OpKatalog&neu" class="btn btn-primary btn-sm">
                        + Neue Operation
                    </a>
                </div>
                <?php
            }
        }
    }

    /* +++++ Rotationen ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
    if (isset($_GET['Rotationen'])) {
        if (isset($_GET['loeschen'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
                    redirect_to($extra);
                }
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $rid = (int)$_GET['id'];
                $mysqli->begin_transaction();
                try {
                    if ($chk = $mysqli->prepare('SELECT idRotation FROM rotations WHERE idRotation = ? AND idFachbereich = ? LIMIT 1')) {
                        $chk->bind_param('ii', $rid, $fachId);
                        $chk->execute();
                        $chkRows = opk_stmt_fetch_all($chk);
                        $chk->close();
                        if (!empty($chkRows)) {
                            if ($assrot = $mysqli->prepare('DELETE FROM ass_rot WHERE idRotation = ?')) {
                                $assrot->bind_param('i', $rid);
                                $assrot->execute();
                                $assrot->close();
                            }
                            if ($stmt = $mysqli->prepare('DELETE FROM rotations WHERE idRotation = ? AND idFachbereich = ?')) {
                                $stmt->bind_param('ii', $rid, $fachId);
                                $stmt->execute();
                                $stmt->close();
                            }
                        }
                    }
                    $mysqli->commit();
                } catch (Throwable $e) {
                    $mysqli->rollback();
                    error_log('Fehler beim Löschen Rotation: ' . $e->getMessage());
                }
                redirect_to($extra);
            }
        } elseif (isset($_GET['neu'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 0);

                        $mysqli->begin_transaction();
                        try {
                            $stmt = $mysqli->prepare('INSERT INTO rotations (idFachbereich, bezeichnung, kurz, topten) VALUES (?, ?, ?, ?)');
                            if (!$stmt) {
                                throw new RuntimeException('Insert rotations fehlgeschlagen.');
                            }
                            $stmt->bind_param('issi', $fachId, $bezeichnung, $kurz, $topten);
                            $stmt->execute();
                            $idmax = (int)$mysqli->insert_id;
                            $stmt->close();

                            if ($assSel = $mysqli->prepare(
                                'SELECT a.idAssistent
                                 FROM assistents a
                                 INNER JOIN users u ON a.idAssistent = u.idUser
                                 WHERE u.idFachbereich = ?'
                            )) {
                                $assSel->bind_param('i', $fachId);
                                $assSel->execute();
                                $assRows = opk_stmt_fetch_all($assSel);
                                $assSel->close();
                                if (!empty($assRows) && ($insertr = $mysqli->prepare('INSERT INTO ass_rot (idAssistent, idRotation, datum) VALUES (?, ?, NULL)'))) {
                                    foreach ($assRows as $a) {
                                        $assId = (int)$a['idAssistent'];
                                        $insertr->bind_param('ii', $assId, $idmax);
                                        $insertr->execute();
                                    }
                                    $insertr->close();
                                }
                            }
                            $mysqli->commit();
                            redirect_to($extra);
                        } catch (Throwable $e) {
                            $mysqli->rollback();
                            error_log('Fehler Rotation neu: ' . $e->getMessage());
                            $errorMsg = 'Rotation konnte nicht angelegt werden.';
                        }
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label for="adm-rn-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-rn-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="45" data-transform="capitalize" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-rn-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-rn-kurz" class="form-control" type="text" name="kurz"
                                       minlength="3" maxlength="10" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-rn-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-rn-top" class="form-select" name="topten" required>
                                    <option value="1">ja</option>
                                    <option value="0">nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        } elseif (isset($_GET['bearbeiten'])) {
            if (secure_bearbeiten('index.php', ['admin'])) {
                if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                    redirect_to($extra);
                }
                $id = (int)$_GET['id'];

                if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bezeichnung'])) {
                    if (!csrf_verify()) {
                        $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                    } else {
                        $postId = (int)($_POST['id'] ?? 0);
                        $bezeichnung = trim((string)($_POST['bezeichnung'] ?? ''));
                        $kurz = trim((string)($_POST['kurz'] ?? ''));
                        $topten = (int)($_POST['topten'] ?? 0);

                        if ($stmt = $mysqli->prepare('UPDATE rotations SET bezeichnung = ?, kurz = ?, topten = ? WHERE idRotation = ? AND idFachbereich = ?')) {
                            $stmt->bind_param('ssiii', $bezeichnung, $kurz, $topten, $postId, $fachId);
                            $stmt->execute();
                            $stmt->close();
                        }
                        redirect_to($extra);
                    }
                }

                $bezeichnung = '';
                $kurz = '';
                $topten = 0;
                if ($stmt = $mysqli->prepare('SELECT bezeichnung, kurz, topten FROM rotations WHERE idRotation = ? AND idFachbereich = ?')) {
                    $stmt->bind_param('ii', $id, $fachId);
                    $stmt->execute();
                    $rows = opk_stmt_fetch_all($stmt);
                    $stmt->close();
                    if (!empty($rows)) {
                        $bezeichnung = (string)$rows[0]['bezeichnung'];
                        $kurz = (string)$rows[0]['kurz'];
                        $topten = (int)$rows[0]['topten'];
                    }
                }
                ?>
                <div class="row justify-content-center">
                    <div class="col-12 col-md-7 col-lg-5">
                        <?php if ($errorMsg !== '') : ?>
                            <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                        <?php endif; ?>
                        <form class="op-form-card" name="form"
                              action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">

                            <div class="mb-3">
                                <label for="adm-rb-bez" class="form-label fw-semibold">Bezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-rb-bez" class="form-control" type="text" name="bezeichnung"
                                       minlength="3" maxlength="45" value="<?php echo e($bezeichnung); ?>"
                                       data-transform="capitalize" required>
                            </div>
                            <div class="mb-3">
                                <label for="adm-rb-kurz" class="form-label fw-semibold">Kurzbezeichnung <span class="text-danger">*</span></label>
                                <input id="adm-rb-kurz" class="form-control" type="text" name="kurz"
                                       minlength="3" maxlength="10" value="<?php echo e($kurz); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="adm-rb-top" class="form-label fw-semibold">Anzeigen lassen? <span class="text-danger">*</span></label>
                                <select id="adm-rb-top" class="form-select" name="topten" required>
                                    <option value="1" <?php echo ($topten === 1) ? 'selected' : ''; ?>>ja</option>
                                    <option value="0" <?php echo ($topten === 0) ? 'selected' : ''; ?>>nein</option>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" type="submit">Speichern</button>
                                <button class="btn btn-outline-danger" type="reset"
                                        data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                                <a class="btn btn-outline-secondary" href="index.php">Abbrechen</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
            }
        }
    }
}
