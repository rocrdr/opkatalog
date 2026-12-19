<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();

    if (empty($_POST['id']) && !isset($_GET['id'])) {
        $login = secure_data();
        $rows = [];
        if ($stm = $mysqli->prepare(
            "SELECT a.idassistent, u.name
             FROM assistents a
             INNER JOIN users u ON a.idAssistent = u.idUser
             WHERE u.idFachbereich = ? {$login}
             ORDER BY u.name"
        )) {
            $stm->bind_param('i', $fachId);
            $stm->execute();
            $rows = opk_stmt_fetch_all($stm);
            $stm->close();
        }
        ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-7 col-lg-4">
                <form class="op-form-card" action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post">
                    <div class="mb-3">
                        <label for="auswahl-id" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                        <select id="auswahl-id" class="form-select" name="id" required>
                            <?php foreach ($rows as $row) : ?>
                                <option value="<?php echo (int)$row['idassistent']; ?>">
                                    <?php echo e($row['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-grid">
                        <button class="btn btn-success" type="submit">Auswählen</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
    } else {
        if (secure_bearbeiten('index.php?cont=Auswahl', ['admin', 'user', 'boss'])) {
            $hasPostId = isset($_POST['id']) && is_numeric($_POST['id']);
            $hasGetId = isset($_GET['id']) && is_numeric($_GET['id']);
            if (!$hasPostId && !$hasGetId) {
                redirect_to($extra);
            }

            $id = $hasGetId ? (int)$_GET['id'] : (int)$_POST['id'];

            /* +++++ Rotationen (deterministisches PHP-Pivoting) ++++++++++++++++++++++++++++++++++++ */
            $rotations = [];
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
                }
            }

            $docInfo = null;
            if ($docStmt = $mysqli->prepare(
                "SELECT u.name AS Name,
                        DATE_FORMAT(a.beginn, '%Y-%b') AS Beginn,
                        ((YEAR(CURDATE()) - YEAR(a.beginn)) + (RIGHT(a.beginn, 5) < RIGHT(CURDATE(), 5))) AS Jahr,
                        DATE_FORMAT(a.facharzt, '%Y-%b') AS Facharzt,
                        DATE_FORMAT(MAX(ar.timestamp), '%Y-%b-%d') AS aktualisiert
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 LEFT JOIN ass_rot ar ON a.idAssistent = ar.idAssistent
                 WHERE a.idAssistent = ? AND u.idFachbereich = ?
                 GROUP BY a.idAssistent, u.name, a.beginn, a.facharzt"
            )) {
                $docStmt->bind_param('ii', $id, $fachId);
                $docStmt->execute();
                $docRows = opk_stmt_fetch_all($docStmt);
                $docStmt->close();
                if (!empty($docRows)) {
                    $docInfo = $docRows[0];
                }
            }

            $rotDates = [];
            if ($rdStmt = $mysqli->prepare(
                "SELECT ar.idRotation, DATE_FORMAT(ar.datum, '%Y-%b') AS datum_fmt
                 FROM ass_rot ar
                 INNER JOIN rotations r ON r.idRotation = ar.idRotation
                 WHERE ar.idAssistent = ? AND r.topten = 1 AND r.idFachbereich = ?"
            )) {
                $rdStmt->bind_param('ii', $id, $fachId);
                $rdStmt->execute();
                $rdRows = opk_stmt_fetch_all($rdStmt);
                $rdStmt->close();
                foreach ($rdRows as $rr) {
                    $rotDates[(int)$rr['idRotation']] = (string)($rr['datum_fmt'] ?? '');
                }
            }

            if ($docInfo !== null) {
                echo '<div class="table-responsive op-table-wrap">';
                echo '<table class="table op-table op-table-sticky-col table-hover align-middle">';
                echo '<thead><tr>';
                echo '<th>Name</th><th>Beginn</th><th>Jahr</th><th>Facharzt</th>';
                foreach ($rotations as $rot) {
                    echo '<th title="' . e($rot['bezeichnung']) . '">' . e($rot['kurz']) . '</th>';
                }
                echo '<th>aktualisiert</th>';
                echo '</tr></thead><tbody><tr>';
                echo '<td><a href="index.php?cont=Stammdaten&bearbeiten&id=' . $id . '">' . e($docInfo['Name']) . '</a></td>';
                echo '<td>' . e($docInfo['Beginn'] ?? '') . '</td>';
                echo '<td>' . e($docInfo['Jahr']) . '</td>';
                echo '<td>' . e($docInfo['Facharzt'] ?? '') . '</td>';
                foreach ($rotations as $rot) {
                    echo '<td>' . e($rotDates[(int)$rot['idRotation']] ?? '') . '</td>';
                }
                echo '<td>' . e($docInfo['aktualisiert'] ?? '') . '</td>';
                echo '</tr></tbody></table></div>';
            }

            /* +++++ Fortbildungen ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
            function content_fort(): void
            {
                $mysqli = opk_db();
    $fachId = opk_fachbereich_id();
                $id = (isset($_GET['id']) && is_numeric($_GET['id']))
                    ? (int)$_GET['id']
                    : (int)($_POST['id'] ?? 0);

                if ($stmt = $mysqli->prepare(
                    "SELECT f.facharztkatalog AS Bezeichnung,
                            DATE_FORMAT(af.datum, '%Y-%b') AS Datum
                     FROM assistents a
                     INNER JOIN users u ON a.idAssistent = u.idUser
                     INNER JOIN ass_fort af ON a.idAssistent = af.idAssistent
                     INNER JOIN fortbildung f ON f.idFortbildung = af.idFortbildung
                     WHERE a.idAssistent = ? AND u.idFachbereich = ? AND f.idFachbereich = ?
                     ORDER BY f.idFortbildung"
                )) {
                    $stmt->bind_param('iii', $id, $fachId, $fachId);
                    $stmt->execute();
                    $data = opk_stmt_fetch_columns($stmt);
                    $stmt->close();

                    $columns = $data['columns'];
                    $rows = $data['rows'];

                    echo '<div class="table-responsive op-table-wrap">';
                    echo '<table class="table op-table table-hover align-middle">';
                    echo '<thead><tr>';
                    foreach ($columns as $colName) {
                        echo '<th>' . e($colName) . '</th>';
                    }
                    echo '</tr></thead><tbody>';
                    foreach ($rows as $row) {
                        echo '<tr>';
                        echo '<td class="op-wrap-cell text-start"><a href="index.php?cont=Fortbildungen&bearbeiten&id=' . $id . '">' . e($row[0]) . '</a></td>';
                        echo '<td>' . e($row[1]) . '</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table></div>';
                }
            }

            /* +++++ Operationen ++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++ */
            function content_op(): void
            {
                $mysqli = opk_db();
    $fachId = opk_fachbereich_id();
                require_once __DIR__ . '/../includes/sort.php';

                $id = (isset($_GET['id']) && is_numeric($_GET['id']))
                    ? (int)$_GET['id']
                    : (int)($_POST['id'] ?? 0);

                $allowedColumns = ['idRegion', 'Bezeichnung', 'Anzahl', 'Facharzt', 'aktualisiert'];
                $sortInfo = opk_get_sort($allowedColumns, 'idRegion');

                $sql = "SELECT r.idRegion,
                               r.kurz,
                               o.facharztkatalog,
                               o.bezeichnung AS Bezeichnung,
                               ao.count AS Anzahl,
                               o.countFa AS Facharzt,
                               DATE_FORMAT(ao.timestamp, '%Y-%b-%d') AS aktualisiert
                        FROM assistents a
                        INNER JOIN users u ON a.idAssistent = u.idUser
                        INNER JOIN ass_op ao ON a.idAssistent = ao.idAssistent
                        INNER JOIN operations o ON o.idOperation = ao.idOperation
                        INNER JOIN regions r ON o.idRegion = r.idRegion
                        WHERE a.idAssistent = ? AND u.idFachbereich = ? AND r.idFachbereich = ?
                        ORDER BY {$sortInfo['sql_column']} {$sortInfo['current_dir']}";

                if ($stmt = $mysqli->prepare($sql)) {
                    $stmt->bind_param('iii', $id, $fachId, $fachId);
                    $stmt->execute();
                    $data = opk_stmt_fetch_columns($stmt);
                    $stmt->close();

                    $columns = $data['columns'];
                    $rows = $data['rows'];
                    $colCount = count($columns);

                    echo '<div class="table-responsive op-table-wrap">';
                    echo '<table class="table op-table table-hover align-middle" id="ausaus">';
                    echo '<thead><tr>';
                    for ($i = 3; $i < $colCount; $i++) {
                        $colName = (string)$columns[$i];
                        $arrow = ($sortInfo['column'] === $colName)
                            ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                            : '';
                        echo '<th><a href="index.php?cont=Auswahl&id=' . $id . '&spalte=' . rawurlencode($colName)
                            . '&sort=' . e($sortInfo['next_dir']) . '">' . e($colName . $arrow) . '</a></th>';
                    }
                    echo '</tr></thead><tbody>';

                    foreach ($rows as $row) {
                        $regClass = op_region_class($row[0]);
                        $statusCls = op_status_class($row[4], $row[5]);

                        echo '<tr>';
                        echo '<td class="op-wrap-cell text-start ' . e($regClass) . '">'
                            . '<a href="index.php?cont=Operationen&bearbeiten&id=' . $id . '" '
                            . 'title="' . e($row[2]) . '">' . e($row[3]) . '</a></td>';
                        echo '<td class="' . e($statusCls) . '">' . e($row[4]) . '</td>';
                        for ($i = 5; $i < $colCount; $i++) {
                            echo '<td>' . e($row[$i]) . '</td>';
                        }
                        echo '</tr>';
                    }
                    echo '</tbody></table></div>';
                }
            }
        }
    }
}
