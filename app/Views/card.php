<article class="col-md-6 col-xl-4">
    <div class="card h-100 property-card">
        <a class="property-media" href="<?= e(url('detail', ['id' => $item['id']])) ?>" aria-label="<?= e('Ver ' . $item['title']) ?>">
            <img class="card-img-top property-illustration" src="<?= e($item['cover_id'] ? url('photo', ['id' => $item['cover_id']]) : 'assets/hogar.svg') ?>" alt="<?= e($item['cover_id'] ? 'Fotografía de ' . $item['title'] : 'Ilustración de referencia; esta propiedad aún no tiene fotos') ?>" width="620" height="460" loading="lazy">
            <span class="property-operation">Alquiler</span>
            <?php if ($item['photo_count']): ?><span class="property-photo-count"><?= e($item['photo_count']) ?> fotos</span><?php endif ?>
        </a>
        <div class="card-body d-flex flex-column">
            <p class="eyebrow"><?= e($item['category_name']) ?> · <?= e($item['city']) ?></p>
            <h2 class="card-title"><a href="<?= e(url('detail', ['id' => $item['id']])) ?>"><?= e($item['title']) ?></a></h2>
            <dl class="property-features">
                <div><dt>Habitaciones</dt><dd><?= e($item['bedrooms']) ?></dd></div>
                <div><dt>Baños</dt><dd><?= e($item['bathrooms']) ?></dd></div>
            </dl>
            <p class="small"><?= e(number_format((float) $item['area'], 2)) ?> m² de superficie</p>
            <p class="price mt-auto"><?= e($item['currency']) ?> <?= e(number_format((float) $item['price'], 2)) ?><small> / mes</small></p>
            <a class="btn btn-outline-primary w-100" href="<?= e(url('detail', ['id' => $item['id']])) ?>">Ver propiedad</a>
        </div>
    </div>
</article>
