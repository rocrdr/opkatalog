<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

if (secure_lesen('ok')) {
    require_once __DIR__ . '/../includes/db_daten.php';

    function content_stamm(): void
    {
        $mysqli = opk_db();
        $fachId = opk_fachbereich_id();
        $isAdmin = secure_content_anzeigen(['admin']);
        $isUser = (($_SESSION['gruppe'] ?? '') === 'user');
        $userId = (int)($_SESSION['id'] ?? 0);

        $secondHeader = $isUser ? 'Mein Stand' : 'Abteilung';

        echo '<table class="table op-table table-hover align-middle">';
        echo '<thead><tr>'
            . '<th class="text-start">Stammdaten &amp; Rotationen</th>'
            . '<th class="text-end">' . e($secondHeader) . '</th>'
            . ($isAdmin ? '<th class="text-end no-print">Aktion</th>' : '')
            . '</tr></thead>';
        echo '<tbody>';

        if ($isUser) {
            $fullName = '<span class="text-muted">–</span>';
            $beginnText = '<span class="text-muted">–</span>';
            $facharztText = '<span class="text-muted">–</span>';

            if ($stmt = $mysqli->prepare(
                "SELECT u.name, u.vorname,
                        DATE_FORMAT(a.beginn, '%Y-%b') AS beginn_fmt,
                        DATE_FORMAT(a.facharzt, '%Y-%b') AS facharzt_fmt
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 WHERE a.idAssistent = ?
                 LIMIT 1"
            )) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $infoRows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                if (!empty($infoRows)) {
                    $info = $infoRows[0];
                    $nameCombined = trim((string)($info['vorname'] ?? '') . ' ' . (string)($info['name'] ?? ''));
                    if ($nameCombined !== '') {
                        $fullName = e($nameCombined);
                    }
                    if (!empty($info['beginn_fmt'])) {
                        $beginnText = '<span class="badge text-bg-success-subtle text-success-emphasis border">'
                            . e($info['beginn_fmt']) . '</span>';
                    }
                    if (!empty($info['facharzt_fmt'])) {
                        $facharztText = '<span class="badge text-bg-success-subtle text-success-emphasis border">'
                            . e($info['facharzt_fmt']) . '</span>';
                    }
                }
            }

            $fixedRows = [
                ['Name', $fullName],
                ['Ausbildungsbeginn', $beginnText],
                ['Facharzt', $facharztText],
            ];
            foreach ($fixedRows as $fr) {
                echo '<tr>'
                    . '<td class="text-start">' . e($fr[0]) . '</td>'
                    . '<td class="text-end text-nowrap">' . $fr[1] . '</td>'
                    . ($isAdmin ? '<td class="no-print"></td>' : '')
                    . '</tr>';
            }

            if ($stmt = $mysqli->prepare(
                "SELECT r.idRotation, r.bezeichnung,
                        DATE_FORMAT(ar.datum, '%Y-%b') AS datum_fmt
                 FROM rotations r
                 LEFT JOIN ass_rot ar ON r.idRotation = ar.idRotation AND ar.idAssistent = ?
                 WHERE r.idFachbereich = ?
                 ORDER BY r.idRotation"
            )) {
                $stmt->bind_param('ii', $userId, $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $rid = (int)$row['idRotation'];
                    $datumHtml = !empty($row['datum_fmt'])
                        ? '<span class="badge text-bg-success-subtle text-success-emphasis border">' . e($row['datum_fmt']) . '</span>'
                        : '<span class="text-muted">–</span>';

                    echo '<tr>';
                    echo '<td class="text-start">' . e($row['bezeichnung']) . '</td>';
                    echo '<td class="text-end text-nowrap">' . $datumHtml . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print"></td>';
                    }
                    echo '</tr>';
                }
            }
        } else {
            $totalAss = 0;
            $avgJahrText = '<span class="text-muted">–</span>';
            $facharztCount = 0;

            if ($sumStmt = $mysqli->prepare(
                'SELECT COUNT(*) AS total_ass,
                        ROUND(AVG((YEAR(CURDATE()) - YEAR(a.beginn)) + (RIGHT(a.beginn, 5) < RIGHT(CURDATE(), 5))), 0) AS avg_jahr,
                        SUM(CASE WHEN a.facharzt IS NOT NULL THEN 1 ELSE 0 END) AS facharzt_count
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 WHERE u.idFachbereich = ?'
            )) {
                $sumStmt->bind_param('i', $fachId);
                $sumStmt->execute();
                $sumRows = opk_stmt_fetch_all($sumStmt);
                $sumStmt->close();
                if (!empty($sumRows)) {
                    $summary = $sumRows[0];
                    $totalAss = (int)($summary['total_ass'] ?? 0);
                    $facharztCount = (int)($summary['facharzt_count'] ?? 0);
                    if ($totalAss > 0 && $summary['avg_jahr'] !== null) {
                        $avgJahrText = '<span class="badge text-bg-light border text-dark">Ø ' . (int)$summary['avg_jahr'] . '. Jahr</span>';
                    }
                }
            }

            $fixedRows = [
                ['Name', '<span class="badge text-bg-light border text-dark">' . $totalAss . ' Ärzte</span>'],
                ['Ausbildungsbeginn', $avgJahrText],
                ['Facharzt', '<span class="badge text-bg-light border text-dark">' . $facharztCount . ' / ' . $totalAss . '</span>'],
            ];
            foreach ($fixedRows as $fr) {
                echo '<tr>'
                    . '<td class="text-start">' . e($fr[0]) . '</td>'
                    . '<td class="text-end text-nowrap">' . $fr[1] . '</td>'
                    . ($isAdmin ? '<td class="no-print"></td>' : '')
                    . '</tr>';
            }

            if ($stmt = $mysqli->prepare(
                'SELECT r.idRotation, r.bezeichnung, COUNT(ar.datum) AS done_count
                 FROM rotations r
                 LEFT JOIN ass_rot ar ON r.idRotation = ar.idRotation
                 WHERE r.idFachbereich = ?
                 GROUP BY r.idRotation, r.bezeichnung
                 ORDER BY r.idRotation'
            )) {
                $stmt->bind_param('i', $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $rid = (int)$row['idRotation'];
                    $doneCount = (int)($row['done_count'] ?? 0);

                    echo '<tr>';
                    echo '<td class="text-start">' . e($row['bezeichnung']) . '</td>';
                    echo '<td class="text-end text-nowrap">'
                        . '<span class="badge text-bg-light border text-dark">' . $doneCount . ' / ' . $totalAss . '</span>'
                        . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print">';
                        if (secure_links($rid, ['admin'])) {
                            echo '<a href="index.php?cont=Administration&Rotationen&bearbeiten&id=' . $rid . '" '
                                . 'class="btn btn-sm btn-success me-1">bearbeiten</a>';
                            echo '<form method="post" action="index.php?cont=Administration&Rotationen&loeschen&id=' . $rid . '" '
                                . 'class="d-inline" data-confirm="Sicher löschen?">';
                            echo csrf_field();
                            echo '<button type="submit" class="btn btn-sm btn-danger">löschen</button>';
                            echo '</form>';
                        }
                        echo '</td>';
                    }
                    echo '</tr>';
                }
            }
        }

        if ($isAdmin) {
            echo '<tr class="no-print"><td colspan="3" class="text-center">'
                . '<a href="index.php?cont=Administration&Rotationen&neu" '
                . 'data-confirm="Neuer Eintrag?" class="btn btn-sm btn-info text-white">neue Rotation</a>'
                . '</td></tr>';
        }

        echo '</tbody></table>';
    }

    function content_fort(): void
    {
        $mysqli = opk_db();
        $fachId = opk_fachbereich_id();
        $isAdmin = secure_content_anzeigen(['admin']);
        $isUser = (($_SESSION['gruppe'] ?? '') === 'user');
        $userId = (int)($_SESSION['id'] ?? 0);

        $secondHeader = $isUser ? 'Mein Stand' : 'Abteilung';

        echo '<table class="table op-table table-hover align-middle">';
        echo '<thead><tr>'
            . '<th class="text-start">Facharztkatalog</th>'
            . '<th class="text-end">' . e($secondHeader) . '</th>'
            . ($isAdmin ? '<th class="text-end no-print">Aktion</th>' : '')
            . '</tr></thead>';
        echo '<tbody>';

        if ($isUser) {
            if ($stmt = $mysqli->prepare(
                "SELECT f.idFortbildung, f.facharztkatalog,
                        DATE_FORMAT(af.datum, '%Y-%b') AS datum_fmt
                 FROM fortbildung f
                 LEFT JOIN ass_fort af ON f.idFortbildung = af.idFortbildung AND af.idAssistent = ?
                 WHERE f.idFachbereich = ?
                 ORDER BY f.idFortbildung"
            )) {
                $stmt->bind_param('ii', $userId, $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $datumHtml = !empty($row['datum_fmt'])
                        ? '<span class="badge text-bg-success-subtle text-success-emphasis border">' . e($row['datum_fmt']) . '</span>'
                        : '<span class="text-muted">–</span>';

                    echo '<tr>';
                    echo '<td class="op-wrap-cell text-start">' . e($row['facharztkatalog']) . '</td>';
                    echo '<td class="text-end text-nowrap">' . $datumHtml . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print"></td>';
                    }
                    echo '</tr>';
                }
            }
        } else {
            $totalAss = 0;
            if ($cntStmt = $mysqli->prepare(
                'SELECT COUNT(*) AS total_ass
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 WHERE u.idFachbereich = ?'
            )) {
                $cntStmt->bind_param('i', $fachId);
                $cntStmt->execute();
                $cntRows = opk_stmt_fetch_all($cntStmt);
                $cntStmt->close();
                if (!empty($cntRows)) {
                    $totalAss = (int)($cntRows[0]['total_ass'] ?? 0);
                }
            }

            if ($stmt = $mysqli->prepare(
                'SELECT f.idFortbildung, f.facharztkatalog, COUNT(af.datum) AS done_count
                 FROM fortbildung f
                 LEFT JOIN ass_fort af ON f.idFortbildung = af.idFortbildung
                 WHERE f.idFachbereich = ?
                 GROUP BY f.idFortbildung, f.facharztkatalog
                 ORDER BY f.idFortbildung'
            )) {
                $stmt->bind_param('i', $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $fid = (int)$row['idFortbildung'];
                    $doneCount = (int)($row['done_count'] ?? 0);

                    echo '<tr>';
                    echo '<td class="op-wrap-cell text-start">' . e($row['facharztkatalog']) . '</td>';
                    echo '<td class="text-end text-nowrap">'
                        . '<span class="badge text-bg-light border text-dark">' . $doneCount . ' / ' . $totalAss . '</span>'
                        . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print">';
                        if (secure_links($fid, ['admin'])) {
                            echo '<a href="index.php?cont=Administration&Fortbildungen&bearbeiten&id=' . $fid . '" '
                                . 'class="btn btn-sm btn-success me-1">bearbeiten</a>';
                            echo '<form method="post" action="index.php?cont=Administration&Fortbildungen&loeschen&id=' . $fid . '" '
                                . 'class="d-inline" data-confirm="Sicher löschen?">';
                            echo csrf_field();
                            echo '<button type="submit" class="btn btn-sm btn-danger">löschen</button>';
                            echo '</form>';
                        }
                        echo '</td>';
                    }
                    echo '</tr>';
                }
            }
        }

        if ($isAdmin) {
            echo '<tr class="no-print"><td colspan="3" class="text-center">'
                . '<a href="index.php?cont=Administration&Fortbildungen&neu" '
                . 'data-confirm="Neuer Eintrag?" class="btn btn-sm btn-info text-white">neue Fortbildung</a>'
                . '</td></tr>';
        }

        echo '</tbody></table>';
    }

    function content_op(): void
    {
        $mysqli = opk_db();
        $fachId = opk_fachbereich_id();
        $isAdmin = secure_content_anzeigen(['admin']);
        $isUser = (($_SESSION['gruppe'] ?? '') === 'user');
        $userId = (int)($_SESSION['id'] ?? 0);

        $regionLabel = (string)($_SESSION['region_label'] ?? 'OP-Regionen');
        $katalogLabel = (string)($_SESSION['katalog_label'] ?? 'Operationen');
        $secondHeader = $isUser ? 'Ist / Soll' : 'Soll erfüllt';

        echo '<table class="table op-table table-hover align-middle">';
        echo '<thead><tr>'
            . '<th class="text-start">' . e($regionLabel) . '</th>'
            . '<th class="text-end">' . e($secondHeader) . '</th>'
            . ($isAdmin ? '<th class="text-end no-print">Aktion</th>' : '')
            . '</tr></thead>';
        echo '<tbody>';

        if ($isUser) {
            if ($stmt = $mysqli->prepare(
                'SELECT r.idRegion, r.bezeichnung,
                        o.idOperation,
                        COALESCE(ao.count, 0) AS op_count,
                        COALESCE(o.countFA, 0) AS op_soll
                 FROM regions r
                 LEFT JOIN operations o ON o.idRegion = r.idRegion
                 LEFT JOIN ass_op ao ON ao.idOperation = o.idOperation AND ao.idAssistent = ?
                 WHERE r.idFachbereich = ?
                 ORDER BY r.idRegion, o.idOperation'
            )) {
                $stmt->bind_param('ii', $userId, $fachId);
                $stmt->execute();
                $rawRows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                $byRegion = [];
                foreach ($rawRows as $rr) {
                    $rid = (int)$rr['idRegion'];
                    if (!isset($byRegion[$rid])) {
                        $byRegion[$rid] = [
                            'idRegion' => $rid,
                            'bezeichnung' => (string)$rr['bezeichnung'],
                            'total_count' => 0,
                            'total_soll' => 0,
                            'status' => '',
                            'zero_sub' => 0,
                        ];
                    }
                    if ($rr['idOperation'] !== null) {
                        $c = (int)$rr['op_count'];
                        $s = (int)$rr['op_soll'];
                        $byRegion[$rid]['total_count'] += $c;
                        $byRegion[$rid]['total_soll'] += $s;
                        if ($c <= 0) {
                            $byRegion[$rid]['zero_sub']++;
                        }
                        $byRegion[$rid]['status'] = op_status_worst(
                            $byRegion[$rid]['status'],
                            op_status_class($c, $s)
                        );
                    }
                }

                foreach ($byRegion as $row) {
                    $regId = (int)$row['idRegion'];
                    $bez = (string)$row['bezeichnung'];
                    $totalCount = (int)$row['total_count'];
                    $totalSoll = (int)$row['total_soll'];
                    $zeroSub = (int)$row['zero_sub'];
                    $statusCls = $row['status'] !== '' ? $row['status'] : op_status_class($totalCount, $totalSoll);
                    $pct = ($totalSoll > 0) ? (int)round(($totalCount / $totalSoll) * 100) : 100;
                    $cellTitle = ($totalCount > 0 && $zeroSub > 0)
                        ? ($totalCount . ' / ' . $totalSoll . ' (' . $pct . ' %) – ' . $zeroSub . ' Teilbereich(e) noch bei 0 (Details prüfen)')
                        : ($totalCount . ' / ' . $totalSoll . ' (' . $pct . ' %)');

                    echo '<tr>';
                    echo '<td class="op-wrap-cell text-start">'
                        . '<a href="index.php?cont=OpDetails&id=' . $regId . '&Op=' . rawurlencode($bez) . '">'
                        . e($bez) . '</a></td>';
                    echo '<td class="text-end text-nowrap ' . e($statusCls) . '" title="' . e($cellTitle) . '">'
                        . $totalCount . ' / ' . $totalSoll . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print"></td>';
                    }
                    echo '</tr>';
                }
            }
        } else {
            $totalAss = 0;
            if ($cntStmt = $mysqli->prepare(
                'SELECT COUNT(*) AS total_ass
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser
                 WHERE u.idFachbereich = ?'
            )) {
                $cntStmt->bind_param('i', $fachId);
                $cntStmt->execute();
                $cntRows = opk_stmt_fetch_all($cntStmt);
                $cntStmt->close();
                if (!empty($cntRows)) {
                    $totalAss = (int)($cntRows[0]['total_ass'] ?? 0);
                }
            }

            $fulfilledByRegion = [];
            if ($fStmt = $mysqli->prepare(
                'SELECT a.idAssistent,
                        o.idRegion,
                        COUNT(o.idOperation) AS total_ops,
                        SUM(CASE WHEN COALESCE(ao.count, 0) >= o.countFA THEN 1 ELSE 0 END) AS met_ops
                 FROM assistents a
                 INNER JOIN users u ON a.idAssistent = u.idUser AND u.idFachbereich = ?
                 INNER JOIN regions r ON r.idFachbereich = ?
                 INNER JOIN operations o ON o.idRegion = r.idRegion
                 LEFT JOIN ass_op ao ON ao.idAssistent = a.idAssistent AND ao.idOperation = o.idOperation
                 GROUP BY a.idAssistent, o.idRegion'
            )) {
                $fStmt->bind_param('ii', $fachId, $fachId);
                $fStmt->execute();
                $fRows = opk_stmt_fetch_all($fStmt);
                $fStmt->close();
                foreach ($fRows as $fRow) {
                    $regKey = (int)$fRow['idRegion'];
                    $totalOpsCount = (int)($fRow['total_ops'] ?? 0);
                    $metOpsCount = (int)($fRow['met_ops'] ?? 0);
                    if (!isset($fulfilledByRegion[$regKey])) {
                        $fulfilledByRegion[$regKey] = 0;
                    }
                    if ($totalOpsCount > 0 && $metOpsCount === $totalOpsCount) {
                        $fulfilledByRegion[$regKey]++;
                    }
                }
            }

            if ($stmt = $mysqli->prepare(
                'SELECT idRegion, bezeichnung, countFA
                 FROM regions
                 WHERE idFachbereich = ?
                 ORDER BY idRegion'
            )) {
                $stmt->bind_param('i', $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $regId = (int)$row['idRegion'];
                    $bez = (string)$row['bezeichnung'];
                    $soll = (int)($row['countFA'] ?? 0);
                    $fulfilled = $fulfilledByRegion[$regId] ?? 0;

                    echo '<tr>';
                    echo '<td class="op-wrap-cell text-start">'
                        . '<a href="index.php?cont=OpDetails&id=' . $regId . '&Op=' . rawurlencode($bez) . '">'
                        . e($bez) . '</a></td>';
                    echo '<td class="text-end text-nowrap">'
                        . '<span class="badge text-bg-light border text-dark" title="'
                        . e($fulfilled . ' von ' . $totalAss . ' Ärzten haben alle Richtzahlen (Soll: ' . $soll . ') erfüllt')
                        . '">' . $fulfilled . ' / ' . $totalAss . '</span>'
                        . '</td>';
                    if ($isAdmin) {
                        echo '<td class="text-end text-nowrap no-print">';
                        if (secure_links($regId, ['admin'])) {
                            echo '<a href="index.php?cont=Administration&Operationen&bearbeiten&id=' . $regId . '" '
                                . 'class="btn btn-sm btn-success">bearbeiten</a>';
                        }
                        echo '</td>';
                    }
                    echo '</tr>';
                }
            }
        }

        if ($isAdmin) {
            echo '<tr class="no-print"><td colspan="3" class="text-center">'
                . '<a href="index.php?cont=Administration&OpKatalog" '
                . 'class="btn btn-sm btn-primary me-1">' . e($katalogLabel) . ' &amp; Richtzahlen</a>'
                . '<a href="index.php?cont=Administration&Operationen&neu" '
                . 'data-confirm="Neuen Bereich anlegen?" class="btn btn-sm btn-info text-white">neuer Bereich</a>'
                . '</td></tr>';
        }

        echo '</tbody></table>';
    }

    if (secure_content_anzeigen(['admin'])) {
        function content_user(): void
        {
            $mysqli = opk_db();
            $fachId = opk_fachbereich_id();

            echo '<table class="table op-table table-hover align-middle">';
            echo '<thead><tr><th>Name</th><th>Kürzel</th><th class="no-print">Aktion</th></tr></thead>';
            echo '<tbody>';

            if ($stmt = $mysqli->prepare('SELECT idUser, name, kurz FROM users WHERE idgroup = 2 AND idFachbereich = ? ORDER BY name')) {
                $stmt->bind_param('i', $fachId);
                $stmt->execute();
                $rows = opk_stmt_fetch_all($stmt);
                $stmt->close();

                foreach ($rows as $row) {
                    $uid = (int)$row['idUser'];
                    echo '<tr>';
                    echo '<td class="text-start">' . e($row['name']) . '</td>';
                    echo '<td>' . e($row['kurz']) . '</td>';
                    echo '<td class="text-end text-nowrap no-print">';
                    if (secure_links($uid, ['admin'])) {
                        echo '<a href="index.php?cont=Administration&user&bearbeiten&id=' . $uid . '" '
                            . 'class="btn btn-sm btn-success me-1">bearbeiten</a>';
                        echo '<form method="post" action="index.php?cont=Administration&user&loeschen&id=' . $uid . '" '
                            . 'class="d-inline" data-confirm="Sicher löschen?">';
                        echo csrf_field();
                        echo '<button type="submit" class="btn btn-sm btn-danger">löschen</button>';
                        echo '</form>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
            }

            echo '<tr class="no-print"><td colspan="3" class="text-center">'
                . '<a href="index.php?cont=Administration&user&neu" '
                . 'data-confirm="Neuer Eintrag?" class="btn btn-sm btn-info text-white">neuer Weiterbilder</a>'
                . '</td></tr>';
            echo '</tbody></table>';
        }
    }
}
