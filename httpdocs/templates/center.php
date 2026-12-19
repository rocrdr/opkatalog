<?php
declare(strict_types=1);
?>
<div class="col-12">
    <div class="card op-card">
        <div class="card-header op-card-header text-center">
            <h2><?php echo $headline['h2']; ?></h2>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php include_once __DIR__ . '/../content/' . $content . '.php'; ?>
        </div>
    </div>
</div>
