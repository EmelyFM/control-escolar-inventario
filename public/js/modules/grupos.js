(function () {
    'use strict';

    let dt = null;
    let itemsCache = [];
    const modal = new bootstrap.Modal(document.getElementById('modalGrupo'));
    const form = document.getElementById('formGrupo');
    const filtroGrado = document.getElementById('filtroGradoGrupo');
    const selectGrado = document.getElementById('grupoGrado');

    const loadGradosSelect = async () => {
        const res = await Api.get('api/grados/list');
        const grados = res.data.items || [];
        filtroGrado.innerHTML = '<option value="">Todos los grados</option>';
        selectGrado.innerHTML = '<option value="">Selecciona un grado...</option>';

        grados.forEach((g) => {
            const optFilter = document.createElement('option');
            optFilter.value = g.id_grado;
            optFilter.textContent = g.nombre;
            filtroGrado.appendChild(optFilter);

            if (Number(g.activo) === 1) {
                const optForm = document.createElement('option');
                optForm.value = g.id_grado;
                optForm.textContent = g.nombre;
                selectGrado.appendChild(optForm);
            }
        });
    };

    const renderTable = (items) => {
        itemsCache = items;
        const rows = items.map((g) => {
            const badge = Number(g.activo) === 1
                ? '<span class="badge bg-success">Activo</span>'
                : '<span class="badge bg-secondary">Inactivo</span>';
            const actions = `
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary btn-edit" data-id="${Number(g.id_grupo)}" title="Editar">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" data-id="${Number(g.id_grupo)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>`;
            return [
                escapeHtml(g.grado_nombre),
                `<span class="fw-semibold">${escapeHtml(g.nombre)}</span>`,
                `<span class="badge bg-light text-dark border">${Number(g.total_alumnos || 0)}</span>`,
                badge,
                actions
            ];
        });

        if (!dt) {
            dt = $('#tablaGrupos').DataTable({
                data: rows,
                language: DT_LANG_ES,
                columnDefs: [{ targets: 4, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadGrupos = async () => {
        try {
            const params = filtroGrado.value ? { id_grado: filtroGrado.value } : null;
            const res = await Api.get('api/grupos/list', params);
            renderTable(res.data.items || []);
        } catch (err) {
            Notify.error(err.message);
        }
    };

    filtroGrado.addEventListener('change', loadGrupos);

    document.getElementById('btnNuevoGrupo').addEventListener('click', () => {
        form.reset();
        document.getElementById('grupoId').value = '';
        document.getElementById('grupoActivo').checked = true;
        document.getElementById('modalGrupoTitle').textContent = 'Nuevo Grupo';
        modal.show();
    });

    document.querySelector('#tablaGrupos tbody').addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const id = Number(editBtn.dataset.id);
            const item = itemsCache.find((x) => Number(x.id_grupo) === id);
            if (!item) return;

            document.getElementById('grupoId').value = item.id_grupo;
            selectGrado.value = item.id_grado;
            document.getElementById('grupoNombre').value = item.nombre;
            document.getElementById('grupoActivo').checked = Number(item.activo) === 1;
            document.getElementById('modalGrupoTitle').textContent = 'Editar Grupo';
            modal.show();
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            const id = Number(delBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas eliminar este grupo?', 'Eliminar grupo', 'Sí, eliminar');
            if (!ok) return;

            try {
                const res = await Api.delete('api/grupos/delete', { id_grupo: id });
                Notify.success(res.message);
                await loadGrupos();
            } catch (err) {
                Notify.error(err.message);
            }
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('grupoId').value.trim();
        const payload = {
            id_grado: Number(selectGrado.value),
            nombre: document.getElementById('grupoNombre').value.trim().toUpperCase(),
            activo: document.getElementById('grupoActivo').checked ? 1 : 0
        };

        try {
            let res;
            if (id) {
                payload.id_grupo = Number(id);
                res = await Api.put('api/grupos/update', payload);
            } else {
                res = await Api.post('api/grupos/store', payload);
            }
            modal.hide();
            Notify.success(res.message);
            await loadGrupos();
        } catch (err) {
            Notify.error(err.message);
        }
    });

    onViewReady(async () => {
        try {
            await loadGradosSelect();
            await loadGrupos();
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();
