<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';
    require_once __DIR__ . '/../includes/sort.php';

    $mysqli = opk_db();
    $fachId = opk_fachbereich_id();
    $katalogLabel = (string)($_SESSION['katalog_label'] ?? 'Operationen');
    $id = (int)($_GET['id'] ?? 0);
    $opRaw = (string)($_GET['Op'] ?? '');

    // 1. Korrekte Region direkt aus der DB laden (verhindert falsche Überschriften durch veraltete Links)
    $regionName = $opRaw;
    if ($regStmt = $mysqli->prepare('SELECT idregion, bezeichnung FROM regions WHERE idregion = ? AND idFachbereich = ? LIMIT 1')) {
        $regStmt->bind_param('ii', $id, $fachId);
        $regStmt->execute();
        $regRows = opk_stmt_fetch_all($regStmt);
        $regStmt->close();
        if (!empty($regRows)) {
            $regionName = (string)$regRows[0]['bezeichnung'];
        } else {
            $id = 0;
        }
    }

    // 2. Alle Operationen dieser Region in fester Reihenfolge laden
    $ops = [];
    $allowedColumns = ['Name', 'Jahr', 'aktualisiert'];
    if ($opStmt = $mysqli->prepare(
        'SELECT idoperation, bezeichnung, kurz, facharztkatalog, countFA
         FROM operations
         WHERE idregion = ?
         ORDER BY idoperation'
    )) {
        $opStmt->bind_param('i', $id);
        $opStmt->execute();
        $opRows = opk_stmt_fetch_all($opStmt);
        $opStmt->close();
        foreach ($opRows as $opRow) {
            $opRow['idoperation'] = (int)$opRow['idoperation'];
            $opRow['countFA'] = (int)($opRow['countFA'] ?? 0);
            $ops[] = $opRow;
            if (!empty($opRow['bezeichnung'])) {
                $allowedColumns[] = (string)$opRow['bezeichnung'];
            }
        }
    }

    $sortInfo = opk_get_sort($allowedColumns, 'Name');
    $login = secure_data();

    // 3. Ärzte-Basisdaten inkl. letzter Aktualisierung innerhalb dieser Region
    $doctors = [];
    $docSql = "SELECT a.idassistent,
                      u.name AS Name,
                      ((YEAR(CURDATE()) - YEAR(a.beginn)) + (RIGHT(a.beginn, 5) < RIGHT(CURDATE(), 5))) AS Jahr,
                      DATE_FORMAT(MAX(ao.timestamp), '%Y-%b-%d') AS aktualisiert_fmt,
                      MAX(ao.timestamp) AS aktualisiert_raw
               FROM assistents a
               INNER JOIN users u ON a.idAssistent = u.iduser
               LEFT JOIN ass_op ao ON ao.idAssistent = a.idAssistent
                 AND ao.idoperation IN (SELECT idoperation FROM operations WHERE idregion = ?)
               WHERE u.idFachbereich = ? {$login}
               GROUP BY a.idassistent, u.name, a.beginn
               ORDER BY u.name ASC";

    if ($docStmt = $mysqli->prepare($docSql)) {
        $docStmt->bind_param('ii', $id, $fachId);
        $docStmt->execute();
        $doctors = opk_stmt_fetch_all($docStmt);
        $docStmt->close();
    }

    // 4. OP-Zähler für diese Region laden
    $counts = [];
    $valSql = "SELECT ao.idAssistent, ao.idoperation, ao.count
               FROM ass_op ao
               INNER JOIN operations o ON o.idoperation = ao.idoperation
               INNER JOIN regions r ON r.idregion = o.idregion
               INNER JOIN users u ON ao.idAssistent = u.iduser
               WHERE o.idregion = ? AND r.idFachbereich = ? AND u.idFachbereich = ? {$login}";

    if ($valStmt = $mysqli->prepare($valSql)) {
        $valStmt->bind_param('iii', $id, $fachId, $fachId);
        $valStmt->execute();
        $valRows = opk_stmt_fetch_all($valStmt);
        $valStmt->close();
        foreach ($valRows as $vr) {
            $counts[(int)$vr['idAssistent']][(int)$vr['idoperation']] = (int)($vr['count'] ?? 0);
        }
    }

    $sortCol = $sortInfo['column'];
    $sortDir = ($sortInfo['current_dir'] === 'DESC') ? -1 : 1;
    $sortOpId = 0;
    foreach ($ops as $opItem) {
        if (strcasecmp((string)$opItem['bezeichnung'], $sortCol) === 0) {
            $sortOpId = (int)$opItem['idoperation'];
            break;
        }
    }

    usort($doctors, function (array $a, array $b) use ($sortCol, $sortDir, $sortOpId, $counts): int {
        if ($sortOpId > 0) {
            $va = (int)($counts[(int)$a['idassistent']][$sortOpId] ?? 0);
            $vb = (int)($counts[(int)$b['idassistent']][$sortOpId] ?? 0);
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div class="op-legend">
            <span class="fw-semibold text-secondary me-1">Bereich: <?php echo e($regionName); ?></span>
            <span class="op-legend-badge status-green">Soll erreicht (100 %)</span>
            <span class="op-legend-badge status-yellow">In Arbeit (&ge; 50 %)</span>
            <span class="op-legend-badge status-orange">Begonnen (&lt; 50 %)</span>
            <span class="op-legend-badge status-red">Noch offen (0)</span>
        </div>
        <a href="index.php?cont=Operationen" class="btn btn-outline-secondary btn-sm">Zurück zu <?php echo e($katalogLabel); ?></a>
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
                        <a href="index.php?cont=OpDetails&id=<?php echo $id; ?>&Op=<?php echo rawurlencode($regionName); ?>&spalte=<?php echo rawurlencode($fixedCol); ?>&sort=<?php echo e($sortInfo['next_dir']); ?>">
                            <?php echo e($fixedCol . $arrow); ?>
                        </a>
                    </th>
                <?php endforeach; ?>

                <?php foreach ($ops as $op) :
                    $colName = (string)$op['bezeichnung'];
                    $arrow = ($sortInfo['column'] === $colName)
                        ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                        : '';
                    ?>
                    <th class="op-wrap-cell">
                        <a href="index.php?cont=OpDetails&id=<?php echo $id; ?>&Op=<?php echo rawurlencode($regionName); ?>&spalte=<?php echo rawurlencode($colName); ?>&sort=<?php echo e($sortInfo['next_dir']); ?>"
                           title="<?php echo e($op['facharztkatalog']); ?>">
                            <?php echo e($colName . $arrow); ?>
                        </a>
                        <div class="small fw-normal text-muted">Soll: <?php echo (int)$op['countFA']; ?></div>
                    </th>
                <?php endforeach; ?>

                <?php
                $lastArrow = ($sortInfo['column'] === 'aktualisiert')
                    ? ($sortInfo['current_dir'] === 'ASC' ? ' ▲' : ' ▼')
                    : '';
                ?>
                <th>
                    <a href="index.php?cont=OpDetails&id=<?php echo $id; ?>&Op=<?php echo rawurlencode($regionName); ?>&spalte=aktualisiert&sort=<?php echo e($sortInfo['next_dir']); ?>">
                        <?php echo e('aktualisiert' . $lastArrow); ?>
                    </a>
                </th>
            </tr>
            </thead>

            <tbody>
            <?php foreach ($doctors as $doc) :
                $assId = (int)$doc['idassistent'];
                ?>
                <tr>
                    <td><a href="index.php?cont=Auswahl&id=<?php echo $assId; ?>"><?php echo e($doc['Name']); ?></a></td>
                    <td><?php echo e($doc['Jahr']); ?></td>
                    <?php foreach ($ops as $op) :
                        $oid = (int)$op['idoperation'];
                        $val = (int)($counts[$assId][$oid] ?? 0);
                        $statusCls = op_status_class($val, (int)$op['countFA']);
                        ?>
                        <td class="<?php echo e($statusCls); ?>"><?php echo $val; ?></td>
                    <?php endforeach; ?>
                    <td><?php echo e($doc['aktualisiert_fmt'] ?? ''); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
