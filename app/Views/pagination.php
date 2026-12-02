<ul class="pagination flex-wrap">
<?php for ($n = 1;$n <= $pages;$n++): ?><li class="page-item <?= $n === $page ? 'active' : '' ?>"><a class="page-link" <?= $n === $page ? 'aria-current="page"' : '' ?> href="<?= e(url(isset($search) ? 'catalog' : 'admin', ['page' => $n] + (isset($search) ? ['q' => $search,'category' => $category] : []))) ?>"><?= e($n) ?></a></li><?php endfor ?>
</ul>
