<?php
declare(strict_types=1);
include_once __DIR__ . '/../content/' . $content . '.php';
$colClass = count($layout_box) >= 4 ? 'col-12 col-md-6 col-xxl-3' : 'col-12 col-md-6 col-xl-4';
?>
<div class="<?php echo $colClass; ?>">
    <div class="card op-card h-100">
        <div class="card-header op-card-header op-card-header-link position-relative text-center">
            <h2><?php echo $headline_block[$i]; ?></h2>
        </div>
        <div class="card-body">
            <div class="table-responsive op-table-wrap">
                <?php $content_block[$i](); ?>
            </div>
        </div>
    </div>
</div>
