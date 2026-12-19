<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/secure.php';

$cont = (string)($_GET['cont'] ?? '');
$is403 = ($cont === '403');
?>
<div class="text-center py-2">
    <div class="alert <?php echo $is403 ? 'alert-danger' : 'alert-warning'; ?> mb-4" role="alert">
        <h2 class="h5 fw-bold mb-2">
            <?php echo $is403 ? 'Zugriff verweigert (403)' : 'Fehler – Seite nicht gefunden!'; ?>
        </h2>
        <p class="mb-0">
            Bitte rufen Sie die Anwendung immer über die Startseite auf.
        </p>
    </div>
    <a class="btn btn-primary" href="index.php">Zur Startseite</a>
</div>
