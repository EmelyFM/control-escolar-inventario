(function () {
    'use strict';

    let dt = null;
    let itemsCache = [];
    const modalEl = document.getElementById('modalGrado');
    const modal = new bootstrap.Modal(modalEl);
    const form = document.getElementById('formGrado');

    const renderTable = (items) => {
        itemsCache = items;
        const rows = items.map((g) => {
            const badge = Number(g.activo) === 1
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-secondary">Inactivo</span>';
            const actions = `
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary btn-edit" data-id="${Number(g.id_grado)}" title="Editar">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" data-id="${Number(g.id_grado)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>`;
            return [
                `${Number(g.numero_grado)}°`,
                escapeHtml(g.nombre),
                `<span class="badge bg-light text-dark border">${Number(g.total_grupos || 0)}</span>`,
                `<span class="badge bg-light text-dark border">${Number(g.total_materias || 0)}</span>`,
                badge,
                actions
            ];
        });

        if (!dt) {
            dt = $('#tablaGrados').DataTable({
                data: rows,
                language: DT_LANG_ES,
                columnDefs: [{ targets: 5, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadGrados = async () => {
        try {
            const res = await Api.get('api/grados/list');
            renderTable(res.data.items || []);
        } catch (err) {
            Notify.error(err.message);
        }
    };

    document.getElementById('btnNuevoGrado').addEventListener('click', () => {
        form.reset();
        document.getElementById('gradoId').value = '';
        document.getElementById('gradoActivo').checked = true;
        document.getElementById('modalGradoTitle').textContent = 'Nuevo Grado';
        modal.show();
    });

    document.querySelector('#tablaGrados tbody').addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const id = Number(editBtn.dataset.id);
            const item = itemsCache.find((x) => Number(x.id_grado) === id);
            if (!item) return;

            document.getElementById('gradoId').value = item.id_grado;
            document.getElementById('numeroGrado').value = item.numero_grado;
            document.getElementById('nombreGrado').value = item.nombre;
            document.getElementById('gradoActivo').checked = Number(item.activo) === 1;
            document.getElementById('modalGradoTitle').textContent = 'Editar Grado';
            modal.show();
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            const id = Number(delBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas eliminar este grado académico?', 'Eliminar grado', 'Sí, eliminar');
            if (!ok) return;

            try {
                const res = await Api.delete('api/grados/delete', { id_grado: id });
                Notify.success(res.message);
                await loadGrados();
            } catch (err) {
                Notify.error(err.message);
            }
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('gradoId').value.trim();
        const payload = {
            numero_grado: Number(document.getElementById('numeroGrado').value),
            nombre: document.getElementById('nombreGrado').value.trim(),
            activo: document.getElementById('gradoActivo').checked ? 1 : 0
        };

        try {
            let res;
            if (id) {
                payload.id_grado = Number(id);
                res = await Api.put('api/grados/update', payload);
            } else {
                res = await Api.post('api/grados/store', payload);
            }
            modal.hide();
            Notify.success(res.message);
            await loadGrados();
        } catch (err) {
            Notify.error(err.message);
        }
    });

    onViewReady(loadGrados);
})();
