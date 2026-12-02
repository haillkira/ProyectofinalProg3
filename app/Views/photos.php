<a href="<?= e(url('admin')) ?>">← Volver al panel</a>
<div class="catalog-heading"><div><p class="eyebrow"><?= e($item['title']) ?></p><h1>Fotografías.</h1></div><a class="btn btn-outline-primary" href="<?= e(url('detail', ['id' => $item['id']])) ?>">Ver propiedad</a></div>
<p><?= e(count($photos)) ?> de 8 fotografías. La primera se muestra como portada en el catálogo.</p>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?= e($error) ?></p><?php endif ?>
<form class="validated-form photo-upload" method="post" enctype="multipart/form-data" action="<?= e(url('photos', ['id' => $item['id']])) ?>" novalidate>
    <?= csrf() ?>
    <input type="hidden" name="id" value="<?= e($item['id']) ?>">
    <label for="photos">Agregar fotografías</label>
    <input class="form-control" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-photo-upload data-remaining="<?= e(max(0, 8 - count($photos))) ?>" aria-describedby="photo-help">
    <p class="small mt-2" id="photo-help">JPEG, PNG o WebP. Hasta 5 MB y 12 megapíxeles por foto. Se guardan copias JPEG optimizadas de hasta 1600 px.</p>
    <div class="invalid-feedback">Selecciona fotografías válidas dentro del límite disponible.</div>
    <p class="small" data-upload-status role="status"></p>
    <button class="btn btn-primary" type="submit" <?= count($photos) >= 8 ? 'disabled' : '' ?>>Guardar fotografías</button>
</form>
<div class="row g-4 mt-3">
<?php foreach ($photos as $index => $photo): ?>
    <article class="col-md-6 col-xl-4">
        <div class="card h-100 photo-manager-card">
            <img class="property-illustration" src="<?= e(url('photo', ['id' => $photo['id']])) ?>" alt="<?= e('Fotografía ' . ($index + 1) . ' de ' . $item['title']) ?>" width="620" height="460" loading="lazy">
            <div class="card-body"><h2 class="h5"><?= $index === 0 ? 'Portada actual' : 'Fotografía ' . ($index + 1) ?></h2>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($index !== 0): ?>
                    <form method="post" action="<?= e(url('photo-cover')) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><input type="hidden" name="photo_id" value="<?= e($photo['id']) ?>"><button class="btn btn-sm btn-outline-primary" type="submit">Usar como portada</button></form>
                    <?php endif ?>
                    <form class="delete-form" data-title="<?= e('Fotografía ' . ($index + 1)) ?>" method="post" action="<?= e(url('photo-delete')) ?>"><?= csrf() ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><input type="hidden" name="photo_id" value="<?= e($photo['id']) ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Borrar foto</button></form>
                </div>
            </div>
        </div>
    </article>
<?php endforeach ?>
</div>
