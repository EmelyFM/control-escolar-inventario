(function () {
    'use strict';

    let dt = null;
    let itemsCache = [];
    const modal = new bootstrap.Modal(document.getElementById('modalCiclo'));
    const form = document.getElementById('formCiclo');

    const updateNavbarCycleBadge = (nombre) => {
        const badges = document.querySelectorAll('.app-navbar .badge span');
        badges.forEach((el) => {
            if (el.textContent.startsWith('Ciclo:')) {
                el.textContent = `Ciclo: ${nombre}`;
            }
        });
    };

    const renderTable = (items) => {
        itemsCache = items;
        const rows = items.map((c) => {
            const isActivo = Number(c.activo) === 1;
            const badge = isActivo
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-secondary">Inactivo</span>';
            const activarBtn = isActivo
                ? ''
                : `<button type="button" class="btn btn-outline-success btn-activar" data-id="${Number(c.id_ciclo)}" title="Activar ciclo"><i class="bi bi-check-circle"></i></button>`;
            const actions = `
                <div class="btn-group btn-group-sm">
                    ${activarBtn}
                    <button type="button" class="btn btn-outline-primary btn-edit" data-id="${Number(c.id_ciclo)}" title="Editar">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" data-id="${Number(c.id_ciclo)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>`;
            return [
                `<span class="fw-semibold">${escapeHtml(c.nombre)}</span>`,
                escapeHtml(c.fecha_inicio),
                escapeHtml(c.fecha_fin),
                `<span class="badge bg-light text-dark border">${Number(c.total_inscripciones || 0)}</span>`,
                badge,
                actions
            ];
        });

        if (!dt) {
            dt = $('#tablaCiclos').DataTable({
                data: rows,
                language: DT_LANG_ES,
                order: [[1, 'desc']],
                columnDefs: [{ targets: 5, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadCiclos = async () => {
        try {
            const res = await Api.get('api/ciclos/list');
            const items = res.data.items || [];
            renderTable(items);
            const active = items.find((c) => Number(c.activo) === 1);
            if (active) {
                updateNavbarCycleBadge(active.nombre);
            }
        } catch (err) {
            Notify.error(err.message);
        }
    };

    document.getElementById('btnNuevoCiclo').addEventListener('click', () => {
        form.reset();
        document.getElementById('cicloId').value = '';
        document.getElementById('cicloActivo').checked = false;
        document.getElementById('modalCicloTitle').textContent = 'Nuevo Ciclo Escolar';
        modal.show();
    });

    document.querySelector('#tablaCiclos tbody').addEventListener('click', async (e) => {
        const activarBtn = e.target.closest('.btn-activar');
        if (activarBtn) {
            const id = Number(activarBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas activar este ciclo escolar como el ciclo vigente?', 'Activar ciclo', 'Sí, activar');
            if (!ok) return;

            try {
                const res = await Api.post('api/ciclos/activar', { id_ciclo: id });
                Notify.success(res.message);
                await loadCiclos();
            } catch (err) {
                Notify.error(err.message);
            }
            return;
        }

        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const id = Number(editBtn.dataset.id);
            const item = itemsCache.find((x) => Number(x.id_ciclo) === id);
            if (!item) return;

            document.getElementById('cicloId').value = item.id_ciclo;
            document.getElementById('cicloNombre').value = item.nombre;
            document.getElementById('cicloInicio').value = item.fecha_inicio;
            document.getElementById('cicloFin').value = item.fecha_fin;
            document.getElementById('cicloActivo').checked = Number(item.activo) === 1;
            document.getElementById('modalCicloTitle').textContent = 'Editar Ciclo Escolar';
            modal.show();
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            const id = Number(delBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas eliminar este ciclo escolar?', 'Eliminar ciclo', 'Sí, eliminar');
            if (!ok) return;

            try {
                const res = await Api.delete('api/ciclos/delete', { id_ciclo: id });
                Notify.success(res.message);
                await loadCiclos();
            } catch (err) {
                Notify.error(err.message);
            }
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('cicloId').value.trim();
        const payload = {
            nombre: document.getElementById('cicloNombre').value.trim(),
            fecha_inicio: document.getElementById('cicloInicio').value,
            fecha_fin: document.getElementById('cicloFin').value,
            activo: document.getElementById('cicloActivo').checked ? 1 : 0
        };

        try {
            let res;
            if (id) {
                payload.id_ciclo = Number(id);
                res = await Api.put('api/ciclos/update', payload);
            } else {
                res = await Api.post('api/ciclos/store', payload);
            }
            modal.hide();
            Notify.success(res.message);
            await loadCiclos();
        } catch (err) {
            Notify.error(err.message);
        }
    });

    onViewReady(loadCiclos);
})();
