<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo e($metaDescription); ?>">
    <meta name="robots" content="<?php echo e($metaRobots); ?>">
    <meta name="author" content="Dr. med. Christian Rosch">
    <meta name="theme-color" content="#0f3d5e">
    <link rel="icon" href="favicon.ico?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="pictures/favicon-48x48.png?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="pictures/apple-touch-icon.png?v=2">
    <title><?php echo e($titel); ?></title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/my.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<div class="op-bg-layer" aria-hidden="true"></div>

<header>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top op-navbar">
        <div class="container-xxl">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <img src="pictures/hand-150.png" width="45" height="30" alt="Weiterbildungsübersicht" class="rounded">
                <span>opkatalog.de</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarMain" aria-controls="navbarMain"
                    aria-expanded="false" aria-label="Navigation ein-/ausblenden">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item <?php echo e($active['h']); ?>"><?php echo $home; ?></li>
                    <li class="nav-item <?php echo e($active['s']); ?>"><?php echo $rotationen; ?></li>
                    <li class="nav-item <?php echo e($active['f']); ?>">
                        <a class="nav-link" href="index.php?cont=Fortbildungen">FORTBILDUNGEN</a>
                    </li>
                    <li class="nav-item <?php echo e($active['o']); ?>">
                        <a class="nav-link" href="index.php?cont=Operationen">OPERATIONEN</a>
                    </li>
                    <li class="nav-item <?php echo e($active['a']); ?>">
                        <a class="nav-link" href="index.php?cont=Auswahl">ÜBERSICHT</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0">
                    <span class="badge text-bg-light text-dark px-2 py-2">
                        <?php echo e($_SESSION['name'] ?? ''); ?>
                    </span>
                    <a class="btn btn-outline-warning btn-sm fw-semibold" href="index.php?cont=logout">
                        Ausloggen
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-xxl mt-3">
        <div class="op-hero-banner p-3 p-md-4">
            <div class="row align-items-center g-3">
                <div class="col-3 col-sm-2 col-md-2 col-lg-1 text-center">
                    <a href="index.php">
                        <img src="pictures/hand-640.png" width="640" height="428" class="img-fluid rounded" alt="Skalpell-Logo opkatalog.de">
                    </a>
                </div>
                <div class="col-9 col-sm-10 col-md-10 col-lg-11">
                    <a href="index.php" title="Weiterbildungsübersicht" class="text-decoration-none text-dark">
                        <h1 class="h2 fw-bold mb-1">Weiterbildung</h1>
                    </a>
                    <p class="mb-0 text-secondary fw-medium"><?php echo e($jumbo); ?></p>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="flex-grow-1 py-3 py-md-4">
    <div class="container-xxl">
        <div class="<?php echo e($layout['row']); ?>">
            <?php
            $i = 0; // $i in block.php benötigt
            foreach ($layout_box as $box) {
                include __DIR__ . '/' . $box . '.php';
                $i++;
            }
            ?>
        </div>
    </div>
</main>

<footer class="mt-auto op-footer py-3">
    <div class="container-xxl">
        <div class="row gy-2 align-items-center justify-content-between">
            <div class="col-12 col-lg-auto d-flex flex-wrap align-items-center gap-3">
                <a class="btn btn-sm <?php echo $active['info'] !== '' ? 'btn-info' : 'btn-outline-info'; ?>"
                   href="index.php?cont=info">Konzept &amp; Hintergrund</a>
                <a class="btn btn-sm <?php echo $active['i'] !== '' ? 'btn-light' : 'btn-outline-light'; ?>"
                   href="index.php?cont=Kontakt">Impressum &amp; Datenschutz</a>
                <a href="https://www.linkedin.com/in/christian-rosch" target="_blank" rel="noopener noreferrer"
                   title="LinkedIn Profil von Christian Rosch anzeigen" class="d-inline-flex align-items-center gap-1">
                    <span>&copy; Dr. Christian Rosch</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>
                    </svg>
                </a>
                <a href="https://github.com/rocrdr/opkatalog" target="_blank" rel="noopener noreferrer"
                   title="GitHub-Repository opkatalog anzeigen" class="d-inline-flex align-items-center gap-1">
                    <span>GitHub</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8"/>
                    </svg>
                </a>
            </div>
            <div class="col-12 col-lg-auto d-flex flex-wrap align-items-center gap-3 small">
                <span class="text-white-50">Version: 17.10.2026</span>
                <a target="_blank" rel="noopener noreferrer"
                   href="https://commons.wikimedia.org/wiki/File:Cardiac_operating_room.jpg">OP-Bild: Ruhrfisch/wikimedia (CC BY-SA 2.0)</a>
                <a target="_blank" rel="noopener noreferrer"
                   href="https://pixabay.com/de/skalpell-hand-handschuhen-31123/">Skalpell-Bild: pixabay (CC0 1.0)</a>
                <a class="btn btn-outline-light btn-sm"
                   href="https://www.bundesaerztekammer.de/themen/aerzte/aus-fort-und-weiterbildung/aerztliche-weiterbildung/elogbuch"
                   target="_blank" rel="noopener noreferrer">eLogbuch der BÄK</a>
            </div>
        </div>
    </div>
</footer>

<script src="js/bootstrap.bundle.min.js" defer></script>
<script src="js/app.js" defer></script>
</body>
</html>
