<?php
declare(strict_types=1);
?>
<?php if (isset($paginator) && $paginator->pages() > 1): ?>
    <?= $paginator->render($paginationPath ?? '/', $paginationQuery ?? []) ?>
<?php endif; ?>
