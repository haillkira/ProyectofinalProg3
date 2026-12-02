<a href="<?= e(url('catalog')) ?>">← Volver al catálogo</a>
<header class="detail-heading">
    <div><p class="eyebrow"><?= e($item['category_name']) ?> · <?= e($item['city']) ?></p><h1><?= e($item['title']) ?></h1></div>
    <p class="price"><?= e($item['currency']) ?> <?= e(number_format((float) $item['price'], 2)) ?><small> / mes</small></p>
</header>
<div class="row g-4">
    <div class="col-lg-8">
        <?php if ($photos): ?>
        <section class="property-gallery" data-gallery tabindex="0" aria-label="<?= e('Fotografías de ' . $item['title']) ?>">
            <img id="gallery-stage" class="gallery-stage" data-gallery-stage src="<?= e(url('photo', ['id' => $photos[0]['id']])) ?>" alt="<?= e('Fotografía de ' . $item['title']) ?>" width="1600" height="1000">
            <div class="gallery-controls">
                <button type="button" class="btn btn-light btn-sm" data-gallery-prev <?= count($photos) === 1 ? 'disabled' : '' ?> aria-controls="gallery-stage">Anterior</button>
                <span class="gallery-position" data-gallery-count role="status" aria-live="polite">1 / <?= e(count($photos)) ?></span>
                <button type="button" class="btn btn-light btn-sm" data-gallery-next <?= count($photos) === 1 ? 'disabled' : '' ?> aria-controls="gallery-stage">Siguiente</button>
            </div>
            <div class="gallery-thumbnails">
                <?php foreach ($photos as $index => $photo): ?>
                <button type="button" class="gallery-thumbnail" data-gallery-select="<?= e($index) ?>" data-src="<?= e(url('photo', ['id' => $photo['id']])) ?>" aria-label="<?= e('Mostrar fotografía ' . ($index + 1)) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="gallery-stage">
                    <img src="<?= e(url('photo', ['id' => $photo['id']])) ?>" alt="" width="140" height="95" loading="lazy">
                </button>
                <?php endforeach ?>
            </div>
        </section>
        <?php else: ?>
        <img class="detail-image" src="assets/hogar.svg" alt="Ilustración de referencia; esta propiedad aún no tiene fotos" width="620" height="640">
        <p class="small mt-2">Ilustración de referencia. Esta propiedad aún no tiene fotografías.</p>
        <?php endif ?>
        <section class="detail-description mt-4"><h2 class="h3">Sobre este espacio</h2><p class="preserve-lines"><?= e($item['description']) ?></p></section>
    </div>
    <aside class="col-lg-4" aria-label="Datos de la propiedad">
        <div class="property-summary">
            <h2 class="h4">Conoce los detalles</h2>
            <dl class="property-details">
                <div><dt>Habitaciones</dt><dd><?= e($item['bedrooms']) ?></dd></div>
                <div><dt>Baños</dt><dd><?= e($item['bathrooms']) ?></dd></div>
                <div><dt>Superficie</dt><dd><?= e(number_format((float) $item['area'], 2)) ?> m²</dd></div>
                <div><dt>Dirección</dt><dd><?= e($item['address']) ?></dd></div>
            </dl>
            <p class="small">Publicado por <?= e($item['author']) ?></p>
            <?php if ($item['status'] === 'draft'): ?><p class="alert alert-warning">Borrador privado.</p><?php endif ?>
            <?php $viewer = user();
if ($viewer && ($viewer['role'] === 'admin' || (int) $viewer['id'] === (int) $item['user_id'])): ?>
            <a class="btn btn-outline-primary w-100" href="<?= e(url('photos', ['id' => $item['id']])) ?>">Administrar fotografías</a>
            <?php endif ?>
        </div>
    </aside>
</div>
