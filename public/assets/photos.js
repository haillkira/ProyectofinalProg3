'use strict';
// La galería usa únicamente rutas generadas por el CMS y permite navegación con botones o teclado.
document.querySelectorAll('[data-gallery]').forEach(gallery => {
    const buttons = [...gallery.querySelectorAll('[data-gallery-select]')];
    const stage = gallery.querySelector('[data-gallery-stage]');
    const counter = gallery.querySelector('[data-gallery-count]');
    let current = 0;
    const show = index => {
        current = (index + buttons.length) % buttons.length;
        stage.src = buttons[current].dataset.src;
        counter.textContent = `${current + 1} / ${buttons.length}`;
        buttons.forEach((button, n) => button.setAttribute('aria-pressed', String(n === current)));
    };
    gallery.querySelector('[data-gallery-prev]').addEventListener('click', () => show(current - 1));
    gallery.querySelector('[data-gallery-next]').addEventListener('click', () => show(current + 1));
    buttons.forEach((button, index) => button.addEventListener('click', () => show(index)));
    gallery.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault(); show(current + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
});
// Ayuda inmediata al cargar fotos. PHP verifica nuevamente tamaño, formato, contenido y permisos.
const upload = document.querySelector('[data-photo-upload]');
if (upload) {
    const status = document.querySelector('[data-upload-status]');
    upload.addEventListener('change', () => {
        const files = [...upload.files];
        const remaining = Number(upload.dataset.remaining);
        let error = '';
        if (files.length > remaining) error = `Puedes agregar ${remaining} fotografías más.`;
        if (files.some(file => file.size > 5 * 1024 * 1024)) error = 'Cada fotografía debe ocupar como máximo 5 MB.';
        if (files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) error = 'Selecciona archivos JPEG, PNG o WebP.';
        upload.setCustomValidity(error);
        status.textContent = error || `${files.length} fotografías seleccionadas.`;
    });
}
