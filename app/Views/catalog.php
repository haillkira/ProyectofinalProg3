<div class="catalog-heading"><div><p class="eyebrow">CASAS Y APARTAMENTOS · ALQUILER</p><h1>Encuentra tu espacio.</h1></div><p id="resultCount" aria-live="polite"><?= e($total) ?> publicaciones</p></div>
<form id="catalogFilters" class="filter-form row g-3" method="get" action="index.php">
<input type="hidden" name="r" value="catalog">
<div class="col-md-6"><label for="q">Título o ciudad</label><input class="form-control" id="q" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Santiago, Nagua, Samaná…"></div>
<div class="col-md-4"><label for="category">Categoría</label><select class="form-select" id="category" name="category"><option value="0">Todas las categorías</option><?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= (int)$category === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['total']) ?>)</option><?php endforeach ?></select></div>
<div class="col-md-2 align-self-end"><button class="btn btn-primary w-100" type="submit">Buscar</button></div>
</form>
<div id="fetchStatus" role="status" class="mt-3"></div>
<div id="propertyResults" class="row g-4 mt-2">
<?php foreach ($items as $item): require __DIR__ . '/card.php'; endforeach ?>
<?php if (!$items): ?><p class="col-12">No encontramos propiedades con estos filtros.</p><?php endif ?>
</div>
<nav id="pagination" class="mt-4" aria-label="Paginación"><?php require __DIR__ . '/pagination.php'; ?></nav>
