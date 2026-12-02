'use strict';
// Valida formularios antes de POST. El servidor repite todas las comprobaciones.
document.querySelectorAll('.validated-form').forEach(form => {
    form.addEventListener('submit', event => {
        const password = form.querySelector('#new_password');
        const confirm = form.querySelector('#confirm_password');
        if (password && confirm) confirm.setCustomValidity(password.value === confirm.value ? '' : 'Las contraseñas deben coincidir.');
        if (!form.checkValidity()) {
            event.preventDefault();
            form.querySelector(':invalid')?.focus();
        }
        form.classList.add('was-validated');
    });
});
// La confirmación modal conserva el formulario POST original y su token CSRF.
let pendingDelete = null;
const modalElement = document.getElementById('deleteModal');
const deleteModal = modalElement ? new bootstrap.Modal(modalElement) : null;
document.querySelectorAll('.delete-form').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault(); pendingDelete = form;
        document.getElementById('deleteDescription').textContent = `Se eliminará «${form.dataset.title}». Esta acción es permanente.`;
        deleteModal.show();
    });
});
document.getElementById('confirmDelete')?.addEventListener('click', () => {
    if (pendingDelete) {
        document.getElementById('confirmDelete').disabled = true;
        HTMLFormElement.prototype.submit.call(pendingDelete);
    }
});
// Fetch real al backend: los filtros y la paginación cargan JSON sin recargar el sitio.
const filters = document.getElementById('catalogFilters');
if (filters) {
    let request = null;
    const results = document.getElementById('propertyResults');
    const pagination = document.getElementById('pagination');
    const status = document.getElementById('fetchStatus');
    const make = (tag, classes, text) => {
        const element = document.createElement(tag);
        element.className = classes;
        if (text !== undefined) element.textContent = text;
        return element;
    };
    const load = async page => {
        request?.abort(); request = new AbortController();
        const params = new URLSearchParams(new FormData(filters));
        params.set('r', 'api/properties'); params.set('page', String(page));
        status.textContent = 'Buscando propiedades…';
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(`index.php?${params}`, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Error HTTP ${response.status}`);
            const data = await response.json();
            results.replaceChildren();
            data.items.forEach(item => {
                const article = make('article', 'col-md-6 col-xl-4');
                const card = make('div', 'card h-100 property-card');
                const image = make('img', 'card-img-top property-illustration');
                image.src = item.cover_id ? `index.php?r=photo&id=${encodeURIComponent(item.cover_id)}` : 'assets/hogar.svg';
                image.alt = item.cover_id ? `Fotografía de ${item.title}` : 'Ilustración de referencia; esta propiedad aún no tiene fotos';
                image.loading = 'lazy';
                const body = make('div', 'card-body d-flex flex-column');
                const title = make('h2', 'card-title');
                const link = make('a', '', item.title);
                link.href = `index.php?r=detail&id=${encodeURIComponent(item.id)}`;
                title.append(link);
                const features = make('dl', 'property-features');
                [['Habitaciones', item.bedrooms], ['Baños', item.bathrooms]].forEach(([label, value]) => {
                    const group = make('div', ''); group.append(make('dt', '', label), make('dd', '', value)); features.append(group);
                });
                const detail = make('a', 'btn btn-outline-primary w-100', 'Ver propiedad');
                detail.href = link.href;
                body.append(make('p', 'eyebrow', `${item.category_name} · ${item.city}`), title, features,
                    make('p', 'small', `${Number(item.area).toLocaleString('es-DO')} m² de superficie`),
                    make('p', 'price mt-auto', `${item.currency} ${Number(item.price).toLocaleString('es-DO', { minimumFractionDigits: 2 })} / mes`), detail);
                const media = make('a', 'property-media'); media.href = link.href;
                media.setAttribute('aria-label', `Ver ${item.title}`);
                media.append(image, make('span', 'property-operation', 'Alquiler'));
                if (Number(item.photo_count) > 0) media.append(make('span', 'property-photo-count', `${item.photo_count} fotos`));
                card.append(media, body); article.append(card); results.append(article);
            });
            if (!data.items.length) results.append(make('p', 'col-12', 'No encontramos propiedades con estos filtros.'));
            document.getElementById('resultCount').textContent = `${data.total} publicaciones`;
            pagination.replaceChildren();
            const list = make('ul', 'pagination flex-wrap');
            for (let n = 1; n <= data.pages; n++) {
                const item = make('li', `page-item ${n === data.page ? 'active' : ''}`);
                const link = make('a', 'page-link', n);
                const target = new URLSearchParams(new FormData(filters)); target.set('page', n);
                link.href = `index.php?${target}`;
                if (n === data.page) link.setAttribute('aria-current', 'page');
                item.append(link); list.append(item);
            }
            pagination.append(list);
            status.textContent = `Página ${data.page} de ${data.pages}.`;
            const publicParams = new URLSearchParams(new FormData(filters)); publicParams.set('page', data.page);
            history.replaceState(null, '', `index.php?${publicParams}`);
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'No se pudo cargar el catálogo. Vuelve a buscar en unos segundos.';
        } finally { results.removeAttribute('aria-busy'); }
    };
    filters.addEventListener('submit', event => { event.preventDefault(); load(1); });
    pagination.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (link) { event.preventDefault(); load(new URL(link.href).searchParams.get('page') || 1); }
    });
}
