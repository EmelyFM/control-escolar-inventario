(function () {
    'use strict';

    let dt = null;
    let itemsCache = [];
    const modal = new bootstrap.Modal(document.getElementById('modalMateria'));
    const form = document.getElementById('formMateria');
    const filtroGrado = document.getElementById('filtroGradoMateria');
    const selectGrado = document.getElementById('materiaGrado');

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
        const rows = items.map((m) => {
            const badge = Number(m.activo) === 1
                ? '<span class="badge bg-success">Activa</span>'
                : '<span class="badge bg-secondary">Inactiva</span>';
            const actions = `
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary btn-edit" data-id="${Number(m.id_materia)}" title="Editar">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" data-id="${Number(m.id_materia)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>`;
            return [
                `<code>${escapeHtml(m.clave)}</code>`,
                escapeHtml(m.nombre),
                escapeHtml(m.grado_nombre),
                badge,
                actions
            ];
        });

        if (!dt) {
            dt = $('#tablaMaterias').DataTable({
                data: rows,
                language: DT_LANG_ES,
                columnDefs: [{ targets: 4, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadMaterias = async () => {
        try {
            const params = filtroGrado.value ? { id_grado: filtroGrado.value } : null;
            const res = await Api.get('api/materias/list', params);
            renderTable(res.data.items || []);
        } catch (err) {
            Notify.error(err.message);
        }
    };

    filtroGrado.addEventListener('change', loadMaterias);

    document.getElementById('btnNuevaMateria').addEventListener('click', () => {
        form.reset();
        document.getElementById('materiaId').value = '';
        document.getElementById('materiaActivo').checked = true;
        document.getElementById('modalMateriaTitle').textContent = 'Nueva Materia';
        modal.show();
    });

    document.querySelector('#tablaMaterias tbody').addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const id = Number(editBtn.dataset.id);
            const item = itemsCache.find((x) => Number(x.id_materia) === id);
            if (!item) return;

            document.getElementById('materiaId').value = item.id_materia;
            selectGrado.value = item.id_grado;
            document.getElementById('materiaClave').value = item.clave;
            document.getElementById('materiaNombre').value = item.nombre;
            document.getElementById('materiaActivo').checked = Number(item.activo) === 1;
            document.getElementById('modalMateriaTitle').textContent = 'Editar Materia';
            modal.show();
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            const id = Number(delBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas eliminar esta materia?', 'Eliminar materia', 'Sí, eliminar');
            if (!ok) return;

            try {
                const res = await Api.delete('api/materias/delete', { id_materia: id });
                Notify.success(res.message);
                await loadMaterias();
            } catch (err) {
                Notify.error(err.message);
            }
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('materiaId').value.trim();
        const payload = {
            id_grado: Number(selectGrado.value),
            clave: document.getElementById('materiaClave').value.trim().toUpperCase(),
            nombre: document.getElementById('materiaNombre').value.trim(),
            activo: document.getElementById('materiaActivo').checked ? 1 : 0
        };

        try {
            let res;
            if (id) {
                payload.id_materia = Number(id);
                res = await Api.put('api/materias/update', payload);
            } else {
                res = await Api.post('api/materias/store', payload);
            }
            modal.hide();
            Notify.success(res.message);
            await loadMaterias();
        } catch (err) {
            Notify.error(err.message);
        }
    });

    onViewReady(async () => {
        try {
            await loadGradosSelect();
            await loadMaterias();
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();
