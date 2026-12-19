<?php
declare(strict_types=1);
include_once __DIR__ . '/../content/' . $content . '.php';
?>
<div class="col-12 col-lg-6">
    <div class="card op-card h-100">
        <div class="card-header op-card-header text-center">
            <h2><?php echo $headline['h2_left']; ?></h2>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php $content_left_right[0](); ?>
        </div>
    </div>
</div>

<div class="col-12 col-lg-6">
    <div class="card op-card h-100">
        <div class="card-header op-card-header text-center">
            <h2><?php echo $headline['h2_right']; ?></h2>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php $content_left_right[1](); ?>
        </div>
    </div>
</div>
