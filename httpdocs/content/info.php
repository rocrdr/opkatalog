<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';
?>
<div class="mx-auto" style="max-width: 820px;">
    <h3 class="h4 fw-bold text-primary mb-3">Abstract &amp; Ausgangssituation</h3>

    <p class="lead fs-6 text-body">
        Eine strukturierte und planbare Weiterbildung in chirurgischen Fachgebieten,
        insbesondere in der Orthopädie und Unfallchirurgie, kann nur durch eine zentrale
        elektronische Weiterbildungsübersicht bzw. einen elektronischen OP-Katalog gewährleistet werden.
        In Deutschland gibt es von den Berufsverbänden BDC und DGOU keine Möglichkeit der elektronischen
        Dokumentation.
    </p>

    <p>
        In den meisten Kliniken existieren schriftliche Weiterbildungsübersichten bzw. OP-Kataloge in Form von losen Blattsammlungen,
        die von jedem Arzt in Weiterbildung unregelmäßig jährlich aktualisiert werden.
    </p>

    <p>
        Ein großer Nachteil daran ist, dass diese nicht immer verfügbar und nicht aktuell sind und
        weiterhin nur den Ausbildungsstand eines einzelnen Arztes in Weiterbildung darstellen.
    </p>

    <p>
        Um eine bessere Transparenz der Weiterbildung herstellen zu können und die OP-Einsatzplanung
        vereinfachen zu können, muss eine schnell und intuitiv zu bedienende elektronische Weiterbildungsübersicht (OP-Katalog)
        auf einer zentralen Plattform existieren, die für alle Mitarbeiter einer Abteilung stets verfügbar ist.
    </p>

    <h3 class="h4 fw-bold text-primary mt-4 mb-3">Klinik-Dashboard &amp; BÄK-Richtzahlen (MWBO 2018)</h3>

    <p>
        Statt einer isolierten Einzeldokumentation bietet opkatalog.de sowohl Ärzten in Weiterbildung
        als auch Chef- und Oberärzten einen laufend aktuellen Überblick über den Ausbildungsstand im
        gesamten Team:
    </p>

    <ul class="mb-4">
        <li class="mb-2">
            <strong>Abteilungsüberblick für Weiterbilder:</strong> Chef- und Oberärzte sehen auf einen Blick
            den Weiterbildungsstand des gesamten Teams (erfüllte Soll-Zahlen, Rotationen, Fortbildungen) für
            eine planbare OP-Einsatzplanung.
        </li>
        <li class="mb-2">
            <strong>Aktuelle BÄK-Richtzahlen (MWBO 2018):</strong> Strukturierter OP-Katalog für Orthopädie
            &amp; Unfallchirurgie sowie Visceralchirurgie mit übersichtlichem Ampelsystem und im
            Administrationsbereich individuell anpassbaren Richtzahlen.
        </li>
        <li>
            <strong>Rotationen &amp; Fortbildungen zentral:</strong> ZNA, Intensivstation, Pflichtkurse und
            detaillierte Eingriffszahlen sind jederzeit mobil und am Desktop aktuell abrufbar.
        </li>
    </ul>

    <h3 class="h4 fw-bold text-primary mt-4 mb-3">Technische Umsetzung</h3>

    <p class="mb-4">
        Um eine Plattformunabhängigkeit und Nutzbarkeit ohne clientseitigen Installations- und
        Wartungsaufwand zu gewährleisten, wurde mit Open-Source-Produkten eine
        Webapplikation erstellt. Hierfür wurde eine MySQL-Datenbank gewählt, auf die per
        serverseitiger Skriptsprache PHP zugegriffen wird. Die Ergebnisse werden durch HTML
        und CSS in einem Browser dargestellt. Als clientseitige Skriptsprache kommt JavaScript
        zum Einsatz.
    </p>

    <div class="d-flex flex-wrap gap-2 no-print">
        <?php if (is_logged_in()) : ?>
            <a class="btn btn-primary" href="index.php">Zurück zur Übersicht</a>
        <?php else : ?>
            <a class="btn btn-primary" href="./">Zur Demo-Startseite</a>
            <a class="btn btn-outline-secondary"
               href="https://www.bundesaerztekammer.de/themen/aerzte/aus-fort-und-weiterbildung/aerztliche-weiterbildung/elogbuch"
               target="_blank" rel="noopener noreferrer">eLogbuch der BÄK</a>
        <?php endif; ?>
    </div>
</div>
