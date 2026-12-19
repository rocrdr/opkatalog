<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();

    if (isset($_GET['bearbeiten'])) {
        if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
            redirect_to('index.php?cont=Operationen');
        }

        if (secure_bearbeiten('index.php?cont=Operationen', ['admin', 'user'])) {
            $errorMsg = '';

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
                if (!csrf_verify()) {
                    $errorMsg = 'Ungültiges Sicherheitstoken. Bitte Formular erneut absenden.';
                } else {
                    $id = (int)($_POST['id'] ?? 0);
                    $opRows = [];
                    if ($res = $mysqli->prepare(
                        'SELECT o.idOperation, o.kurz
                         FROM operations o
                         INNER JOIN regions r ON o.idRegion = r.idRegion
                         WHERE r.idFachbereich = ?'
                    )) {
                        $res->bind_param('i', $fachId);
                        $res->execute();
                        $opRows = opk_stmt_fetch_all($res);
                        $res->close();
                    }

                    if ($stmt = $mysqli->prepare('UPDATE ass_op SET count = ? WHERE idAssistent = ? AND idOperation = ?')) {
                        foreach ($opRows as $r) {
                            $kurzKey = (string)$r['kurz'];
                            $opId = (int)$r['idOperation'];
                            $anzahl = max(0, (int)($_POST[$kurzKey] ?? 0));
                            $stmt->bind_param('iii', $anzahl, $id, $opId);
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
                'SELECT r.idregion, u.name, r.kurz AS region_kurz, o.bezeichnung, o.facharztkatalog, o.kurz, ao.count
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.iduser
                 INNER JOIN ass_op ao ON a.idAssistent = ao.idAssistent
                 INNER JOIN operations o ON o.idOperation = ao.idOperation
                 INNER JOIN regions r ON o.idRegion = r.idRegion
                 WHERE a.idassistent = ? AND u.idFachbereich = ?
                 ORDER BY r.idRegion, o.idOperation'
            )) {
                $stmt->bind_param('ii', $id, $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();
            }

            $nameVal = $rows[0]['name'] ?? '';
            ?>
            <div class="row justify-content-center">
                <div class="col-12 col-md-9 col-lg-6">
                    <?php if ($errorMsg !== '') : ?>
                        <div class="alert alert-danger mb-3" role="alert"><?php echo e($errorMsg); ?></div>
                    <?php endif; ?>

                    <form class="op-form-card" name="form"
                          action="<?php echo e($_SERVER['REQUEST_URI'] ?? 'index.php'); ?>" method="post" id="opbe">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">

                        <div class="mb-3">
                            <label for="op-name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                            <input id="op-name" class="form-control" type="text" name="name" maxlength="20"
                                   value="<?php echo e($nameVal); ?>" readonly required>
                        </div>

                        <?php foreach ($rows as $idx => $row) : ?>
                            <?php $regClass = op_region_class($row['idregion']); ?>
                            <div class="mb-3 p-2 rounded <?php echo e($regClass); ?>">
                                <label for="op-<?php echo $idx; ?>" class="form-label fw-semibold mb-1"
                                       title="<?php echo e($row['facharztkatalog']); ?>">
                                    <?php echo e($row['bezeichnung']); ?>
                                </label>
                                <input id="op-<?php echo $idx; ?>" class="form-control" type="number"
                                       name="<?php echo e($row['kurz']); ?>"
                                       min="0" max="9999" value="<?php echo e($row['count']); ?>">
                            </div>
                        <?php endforeach; ?>

                        <div class="d-grid gap-2 mt-4">
                            <button class="btn btn-success" type="submit">Speichern</button>
                            <button class="btn btn-outline-danger" type="reset"
                                    data-confirm="Eingaben rückgängig machen?">Zurücksetzen</button>
                            <a class="btn btn-outline-secondary" href="index.php?cont=Operationen">Abbrechen</a>
                        </div>
                    </form>
                </div>
            </div>
            <?php
        }
    } else {
        /* +++++ Operationen Ausgabe (deterministisches PHP-Pivoting) ++++++++++++++++++++++++++++++++ */
        require_once __DIR__ . '/../includes/sort.php';

        $regions = [];
        $allowedColumns = ['Name', 'Jahr', 'aktualisiert'];
        if ($regStmt = $mysqli->prepare(
            'SELECT idregion, bezeichnung, kurz, countFA
             FROM regions
             WHERE topten = 1 AND idFachbereich = ?
             ORDER BY idregion'
        )) {
            $regStmt->bind_param('i', $fachId);
            $regStmt->execute();
            $regRows = opk_stmt_fetch_all($regStmt);
            $regStmt->close();
            foreach ($regRows as $rc) {
                $rc['idregion'] = (int)$rc['idregion'];
                $rc['countFA'] = (int)($rc['countFA'] ?? 0);
                $regions[] = $rc;
                if (!empty($rc['kurz'])) {
                    $allowedColumns[] = (string)$rc['kurz'];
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
                          DATE_FORMAT(MAX(ao.timestamp), '%Y-%b-%d') AS aktualisiert_fmt,
                          MAX(ao.timestamp) AS aktualisiert_raw
                   FROM assistents a
                   INNER JOIN users u ON a.idAssistent = u.iduser
                   LEFT JOIN ass_op ao ON a.idAssistent = ao.idAssistent
                   WHERE u.idFachbereich = ? {$login}
                   GROUP BY a.idassistent, u.name, a.beginn
                   ORDER BY u.name ASC";

        if ($docStmt = $mysqli->prepare($docSql)) {
            $docStmt->bind_param('i', $fachId);
            $docStmt->execute();
            $doctors = opk_stmt_fetch_all($docStmt);
            $docStmt->close();
        }

        $sums = [];
        $statuses = [];
        $zeroCounts = [];
        $valSql = "SELECT ao.idAssistent,
                          o.idregion,
                          o.idoperation,
                          ao.count,
                          o.countFA
                   FROM ass_op ao
                   INNER JOIN operations o ON o.idoperation = ao.idoperation
                   INNER JOIN regions r ON r.idregion = o.idregion
                   INNER JOIN users u ON ao.idAssistent = u.iduser
                   WHERE r.topten = 1 AND r.idFachbereich = ? AND u.idFachbereich = ? {$login}";

        if ($valStmt = $mysqli->prepare($valSql)) {
            $valStmt->bind_param('ii', $fachId, $fachId);
            $valStmt->execute();
            $valRows = opk_stmt_fetch_all($valStmt);
            $valStmt->close();

            foreach ($valRows as $vr) {
                $aid = (int)$vr['idAssistent'];
                $rid = (int)$vr['idregion'];
                $cnt = (int)($vr['count'] ?? 0);
                $fa = (int)($vr['countFA'] ?? 0);

                if (!isset($sums[$aid][$rid])) {
                    $sums[$aid][$rid] = 0;
                }
                if (!isset($zeroCounts[$aid][$rid])) {
                    $zeroCounts[$aid][$rid] = 0;
                }
                $sums[$aid][$rid] += $cnt;
                if ($cnt <= 0) {
                    $zeroCounts[$aid][$rid]++;
                }

                $opStatus = op_status_class($cnt, $fa);
                $statuses[$aid][$rid] = op_status_worst($statuses[$aid][$rid] ?? '', $opStatus);
            }
        }

        $sortCol = $sortInfo['column'];
        $sortDir = ($sortInfo['current_dir'] === 'DESC') ? -1 : 1;
        $sortRegionId = 0;
        foreach ($regions as $rItem) {
            if (strcasecmp((string)$rItem['kurz'], $sortCol) === 0) {
                $sortRegionId = (int)$rItem['idregion'];
                break;
            }
        }

        usort($doctors, function (array $a, array $b) use ($sortCol, $sortDir, $sortRegionId, $sums): int {
            if ($sortRegionId > 0) {
                $va = (int)($sums[(int)$a['idassistent']][$sortRegionId] ?? 0);
                $vb = (int)($sums[(int)$b['idassistent']][$sortRegionId] ?? 0);
                return ($va <=> $vb) * $sortDir;
            }
            if ($sortCol === 'Jahr') {
                return (((int)$a['Jahr']) <=> ((int)$b['Jahr'])) * $sortDir;
            }
            if ($sortCol === 'aktualisiert') {
                return strcmp((string)($a['aktualisiert_raw'] ?? ''), (string)($b['aktualisiert_raw'] ?? '')) * $sortDir;
            }
            return strcasecmp((string)$a['Name'], (string)$b['Name']) * $sortDir;
        });
        ?>
        <div class="op-legend mb-3 no-print">
            <span class="fw-semibold text-secondary me-1">Facharzt-Status:</span>
            <span class="op-legend-badge status-green">Soll erreicht (100 %)</span>
            <span class="op-legend-badge status-yellow">In Arbeit (&ge; 50 %)</span>
            <span class="op-legend-badge status-orange">Begonnen (&lt; 50 %)</span>
            <span class="op-legend-badge status-red">Noch offen (Teilbereich = 0)</span>
        </div>

        <div class="table-responsive op-table-wrap">
            <table class="table op-table op-table-sticky-col table-hover align-middle" id="opaus">
                <thead>
                <tr>
                    <?php foreach (['Name', 'Jahr'] as $fixedCol) :
                        $arrow = ($sortInfo['column'] === $fixedCol)
                            ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                            : '';
                        ?>
                        <th>
                            <a href="index.php?cont=Operationen&spalte=<?php echo rawurlencode($fixedCol); ?>&sort=<?php echo e($sortInfo['next_dir']); ?>">
                                <?php echo e($fixedCol . $arrow); ?>
                            </a>
                        </th>
                    <?php endforeach; ?>

                    <?php foreach ($regions as $reg) :
                        $colName = (string)$reg['kurz'];
                        $title = (string)$reg['bezeichnung'] . ' (Soll: ' . (int)$reg['countFA'] . ')';
                        $arrow = ($sortInfo['column'] === $colName)
                            ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                            : '';
                        ?>
                        <th>
                            <a href="index.php?cont=Operationen&spalte=<?php echo rawurlencode($colName); ?>&sort=<?php echo e($sortInfo['next_dir']); ?>"
                               title="<?php echo e($title); ?>">
                                <?php echo e($colName . $arrow); ?>
                            </a>
                        </th>
                    <?php endforeach; ?>

                    <?php
                    $lastArrow = ($sortInfo['column'] === 'aktualisiert')
                        ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                        : '';
                    ?>
                    <th>
                        <a href="index.php?cont=Operationen&spalte=aktualisiert&sort=<?php echo e($sortInfo['next_dir']); ?>">
                            <?php echo e('aktualisiert' . $lastArrow); ?>
                        </a>
                    </th>
                    <?php if ($canEdit) : ?>
                        <th class="no-print">Aktion</th>
                    <?php endif; ?>
                </tr>
                </thead>

                <tbody>
                <?php foreach ($doctors as $doc) :
                    $assId = (int)$doc['idassistent'];
                    ?>
                    <tr>
                        <td>
                            <a href="index.php?cont=Auswahl&id=<?php echo $assId; ?>"><?php echo e($doc['Name']); ?></a>
                        </td>
                        <td><?php echo e($doc['Jahr']); ?></td>

                        <?php foreach ($regions as $reg) :
                            $rid = (int)$reg['idregion'];
                            $regSoll = (int)($reg['countFA'] ?? 0);
                            $val = (int)($sums[$assId][$rid] ?? 0);
                            $zeroSub = (int)($zeroCounts[$assId][$rid] ?? 0);
                            $statusCls = $statuses[$assId][$rid] ?? 'status-red';
                            $pct = ($regSoll > 0) ? (int)round(($val / $regSoll) * 100) : 100;
                            $cellTitle = ($val > 0 && $zeroSub > 0)
                                ? ($val . ' / ' . $regSoll . ' (' . $pct . ' %) – ' . $zeroSub . ' Teilbereich(e) noch bei 0 (Details prüfen)')
                                : ($val . ' / ' . $regSoll . ' (' . $pct . ' %)');
                            ?>
                            <td class="<?php echo e($statusCls); ?>"
                                title="<?php echo e($cellTitle); ?>"><?php echo $val; ?></td>
                        <?php endforeach; ?>

                        <td><?php echo e($doc['aktualisiert_fmt'] ?? ''); ?></td>
                        <?php if ($canEdit) : ?>
                            <td class="text-nowrap no-print">
                                <?php if (secure_links($assId, ['user', 'admin'])) : ?>
                                    <a href="index.php?cont=Operationen&bearbeiten&id=<?php echo $assId; ?>"
                                       class="btn btn-sm btn-success">bearbeiten</a>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>

                <?php if ($regions !== []) : ?>
                    <tfoot class="no-print">
                    <tr>
                        <th></th>
                        <th></th>
                        <?php foreach ($regions as $reg) :
                            $regIdLink = (int)$reg['idregion'];
                            $opTitle = (string)$reg['bezeichnung'];
                            ?>
                            <th>
                                <a href="index.php?cont=OpDetails&id=<?php echo $regIdLink; ?>&Op=<?php echo rawurlencode($opTitle); ?>"
                                   title="<?php echo e($opTitle); ?>"
                                   class="btn btn-outline-primary btn-sm">Details</a>
                            </th>
                        <?php endforeach; ?>
                        <th></th>
                        <?php if ($canEdit) : ?>
                            <th></th>
                        <?php endif; ?>
                    </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
        <?php
    }
}
