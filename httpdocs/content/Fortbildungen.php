<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();

    if (isset($_GET['bearbeiten'])) {
        if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
            redirect_to('index.php?cont=Fortbildungen');
        }

        if (secure_bearbeiten('index.php?cont=Fortbildungen', ['admin', 'user'])) {
            $errorMsg = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                if (!csrf_verify()) {
                    $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                } else {
                    $id = (int)($_POST['id'] ?? 0);
                    $fortRows = [];
                    if ($res = $mysqli->prepare('SELECT idFortbildung, kurz FROM fortbildung WHERE idFachbereich = ?')) {
                        $res->bind_param('i', $fachId);
                        $res->execute();
                        $fortRows = opk_stmt_fetch_all($res);
                        $res->close();
                    }

                    if ($stmt = $mysqli->prepare('UPDATE ass_fort SET datum = ? WHERE idAssistent = ? AND idFortbildung = ?')) {
                        foreach ($fortRows as $r) {
                            $kurzKey = (string)$r['kurz'];
                            $fortId = (int)$r['idFortbildung'];
                            $rawVal = trim((string)($_POST[$kurzKey] ?? ''));
                            $datumVal = ($rawVal === '') ? null : $rawVal;
                            $stmt->bind_param('sii', $datumVal, $id, $fortId);
                            $stmt->execute();
                        }
                        $stmt->close();
                    }
                    redirect_to($extra);
                }
            }

            $id = (int)$_GET['id'];
            $rows = [];
            if ($stmt = $mysqli->prepare(
                'SELECT u.name, f.facharztkatalog, f.kurz, af.datum
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 INNER JOIN ass_fort af ON a.idAssistent = af.idAssistent
                 INNER JOIN fortbildung f ON f.idfortbildung = af.idFortbildung
                 WHERE a.idassistent = ? AND u.idFachbereich = ? AND f.idFachbereich = ?
                 ORDER BY f.idFortbildung'
            )) {
                $stmt->bind_param('iii', $id, $fachId, $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();
            }

            $nameVal = $rows[0]['name'] ?? '';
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
                            <label for="fort-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                            <input id="fort-name" class="form-control" type="text" name="name" maxlength="30"
                                   value="<?php echo e($nameVal); ?>" readonly required>
                        </div>

                        <?php foreach ($rows as $idx => $row) : ?>
                            <div class="mb-3">
                                <label for="fort-<?php echo $idx; ?>" class="form-label fw-semibold">
                                    <?php echo e($row['facharztkatalog']); ?>
                                </label>
                                <input id="fort-<?php echo $idx; ?>" class="form-control" type="date"
                                       name="<?php echo e($row['kurz']); ?>"
                                       value="<?php echo e($row['datum']); ?>"
                                       min="2000-01-01" max="<?php echo e(date('Y-m-d')); ?>">
                            </div>
                        <?php endforeach; ?>

                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-success" type="submit">Speichern</button>
                            <button class="btn btn-outline-danger" type="reset"
                                    data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                            <a class="btn btn-outline-secondary" href="index.php?cont=Fortbildungen">Abbrechen</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php
        }
    } else {
        /* +++++ Fortbildungen Ausgabe (deterministisches PHP-Pivoting) ++++++++++++++++++++++++++++++ */
        require_once __DIR__ . '/../includes/sort.php';

        $forts = [];
        $allowedColumns = ['Name', 'Jahr', 'aktualisiert'];
        if ($fortStmt = $mysqli->prepare(
            'SELECT idfortbildung, bezeichnung, facharztkatalog
             FROM fortbildung
             WHERE topten = 1 AND idFachbereich = ?
             ORDER BY idfortbildung'
        )) {
            $fortStmt->bind_param('i', $fachId);
            $fortStmt->execute();
            $fortRows = opk_stmt_fetch_all($fortStmt);
            $fortStmt->close();
            foreach ($fortRows as $fc) {
                $fc['idfortbildung'] = (int)$fc['idfortbildung'];
                $forts[] = $fc;
                if (!empty($fc['bezeichnung'])) {
                    $allowedColumns[] = (string)$fc['bezeichnung'];
                }
            }
        }

        $sortInfo = opk_get_sort($allowedColumns, 'Name');
        $login = secure_data();
        $canEdit = secure_content_anzeigen(['user', 'admin']);

        $doctors = [];
        $docSql = "SELECT a.idassistent,
                          u.name AS Name,
                          ((YEAR(CURDATE()) - YEAR(a.beginn)) + (RIGHT(a.beginn, 5) < RIGHT(CURDATE(), 5))) AS Jahr,
                          DATE_FORMAT(MAX(af.timestamp), '%Y-%b') AS aktualisiert_fmt,
                          MAX(af.timestamp) AS aktualisiert_raw
                   FROM assistents a
                   INNER JOIN users u ON a.idAssistent = u.idUser
                   LEFT JOIN ass_fort af ON a.idAssistent = af.idAssistent
                   WHERE u.idFachbereich = ? {$login}
                   GROUP BY a.idassistent, u.name, a.beginn
                   ORDER BY u.name ASC";

        if ($docStmt = $mysqli->prepare($docSql)) {
            $docStmt->bind_param('i', $fachId);
            $docStmt->execute();
            $doctors = opk_stmt_fetch_all($docStmt);
            $docStmt->close();
        }

        $datesFmt = [];
        $datesRaw = [];
        $valSql = "SELECT af.idAssistent, af.idFortbildung,
                          DATE_FORMAT(af.datum, '%Y-%b') AS datum_fmt,
                          af.datum AS datum_raw
                   FROM ass_fort af
                   INNER JOIN fortbildung f ON f.idfortbildung = af.idFortbildung
                   INNER JOIN users u ON af.idAssistent = u.idUser
                   WHERE f.topten = 1 AND f.idFachbereich = ? AND u.idFachbereich = ? {$login}";

        if ($valStmt = $mysqli->prepare($valSql)) {
            $valStmt->bind_param('ii', $fachId, $fachId);
            $valStmt->execute();
            $valRows = opk_stmt_fetch_all($valStmt);
            $valStmt->close();
            foreach ($valRows as $vr) {
                $aid = (int)$vr['idAssistent'];
                $fid = (int)$vr['idFortbildung'];
                $datesFmt[$aid][$fid] = (string)($vr['datum_fmt'] ?? '');
                $datesRaw[$aid][$fid] = (string)($vr['datum_raw'] ?? '');
            }
        }

        $sortCol = $sortInfo['column'];
        $sortDir = ($sortInfo['current_dir'] === 'DESC') ? -1 : 1;
        $sortFortId = 0;
        foreach ($forts as $fItem) {
            if (strcasecmp((string)$fItem['bezeichnung'], $sortCol) === 0) {
                $sortFortId = (int)$fItem['idfortbildung'];
                break;
            }
        }

        usort($doctors, function (array $a, array $b) use ($sortCol, $sortDir, $sortFortId, $datesRaw): int {
            if ($sortFortId > 0) {
                $da = (string)($datesRaw[(int)$a['idassistent']][$sortFortId] ?? '');
                $db = (string)($datesRaw[(int)$b['idassistent']][$sortFortId] ?? '');
                return strcmp($da, $db) * $sortDir;
            }
            if ($sortCol === 'Jahr') {
                return (((int)$a['Jahr']) <=> ((int)$b['Jahr'])) * $sortDir;
            }
            if ($sortCol === 'aktualisiert') {
                return strcmp((string)($a['aktualisiert_raw'] ?? ''), (string)($b['aktualisiert_raw'] ?? '')) * $sortDir;
            }
            return strcasecmp((string)$a['Name'], (string)$b['Name']) * $sortDir;
        });

        echo '<div class="table-responsive op-table-wrap">';
        echo '<table class="table op-table op-table-sticky-col table-hover align-middle">';
        echo '<thead><tr>';

        foreach (['Name', 'Jahr'] as $fixedCol) {
            $arrow = ($sortInfo['column'] === $fixedCol)
                ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                : '';
            echo '<th><a href="index.php?cont=Fortbildungen&spalte=' . rawurlencode($fixedCol)
                . '&sort=' . e($sortInfo['next_dir']) . '">' . e($fixedCol . $arrow) . '</a></th>';
        }

        foreach ($forts as $fort) {
            $colName = (string)$fort['bezeichnung'];
            $title = (string)($fort['facharztkatalog'] ?? '');
            $arrow = ($sortInfo['column'] === $colName)
                ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                : '';
            echo '<th><a href="index.php?cont=Fortbildungen&spalte=' . rawurlencode($colName)
                . '&sort=' . e($sortInfo['next_dir']) . '" title="' . e($title) . '">'
                . e($colName . $arrow) . '</a></th>';
        }

        $lastArrow = ($sortInfo['column'] === 'aktualisiert')
            ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
            : '';
        echo '<th><a href="index.php?cont=Fortbildungen&spalte=aktualisiert'
            . '&sort=' . e($sortInfo['next_dir']) . '">' . e('aktualisiert' . $lastArrow) . '</a></th>';
        if ($canEdit) {
            echo '<th class="no-print">Aktion</th>';
        }
        echo '</tr></thead>';

        echo '<tbody>';
        foreach ($doctors as $doc) {
            $assId = (int)$doc['idassistent'];
            echo '<tr>';
            echo '<td><a href="index.php?cont=Auswahl&id=' . $assId . '">' . e($doc['Name']) . '</a></td>';
            echo '<td>' . e($doc['Jahr']) . '</td>';
            foreach ($forts as $fort) {
                $fid = (int)$fort['idfortbildung'];
                echo '<td>' . e($datesFmt[$assId][$fid] ?? '') . '</td>';
            }
            echo '<td>' . e($doc['aktualisiert_fmt'] ?? '') . '</td>';

            if ($canEdit) {
                echo '<td class="text-nowrap no-print">';
                if (secure_links($assId, ['user', 'admin'])) {
                    echo '<a href="index.php?cont=Fortbildungen&bearbeiten&id=' . $assId . '" '
                        . 'class="btn btn-sm btn-success">bearbeiten</a>';
                }
                echo '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }
}
