(function () {
    'use strict';

    let dt = null;
    let itemsCache = [];
    let gruposCache = [];

    const modal = new bootstrap.Modal(document.getElementById('modalInscripcion'));
    const form = document.getElementById('formInscripcion');

    const filtroCiclo = document.getElementById('filtroCicloInsc');
    const filtroGrado = document.getElementById('filtroGradoInsc');
    const filtroGrupo = document.getElementById('filtroGrupoInsc');

    const inscCiclo = document.getElementById('inscCiclo');
    const inscAlumno = document.getElementById('inscAlumno');
    const inscGrado = document.getElementById('inscGrado');
    const inscGrupo = document.getElementById('inscGrupo');

    const populateGrupoSelect = (targetEl, idGrado, emptyText = 'Selecciona grupo...') => {
        targetEl.innerHTML = `<option value="">${emptyText}</option>`;
        gruposCache
            .filter((g) => Number(g.activo) === 1 && (!idGrado || Number(g.id_grado) === Number(idGrado)))
            .forEach((g) => {
                const opt = document.createElement('option');
                opt.value = g.id_grupo;
                opt.textContent = idGrado ? g.nombre : `${g.grado_nombre} "${g.nombre}"`;
                targetEl.appendChild(opt);
            });
    };

    const loadCatalogs = async () => {
        const [ciclosRes, gradosRes, gruposRes, alumnosRes] = await Promise.all([
            Api.get('api/ciclos/list'),
            Api.get('api/grados/list', { activos: 1 }),
            Api.get('api/grupos/list', { activos: 1 }),
            Api.get('api/alumnos/list', { activos: 1 })
        ]);

        const ciclos = ciclosRes.data.items || [];
        const grados = gradosRes.data.items || [];
        gruposCache = gruposRes.data.items || [];
        const alumnos = alumnosRes.data.items || [];

        filtroCiclo.innerHTML = '<option value="">Todos los ciclos</option>';
        inscCiclo.innerHTML = '<option value="">Selecciona ciclo...</option>';
        ciclos.forEach((c) => {
            const label = Number(c.activo) === 1 ? `${c.nombre} (Activo)` : c.nombre;
            const optF = new Option(label, c.id_ciclo);
            const optM = new Option(label, c.id_ciclo);
            if (Number(c.activo) === 1) {
                optF.selected = true;
                optM.selected = true;
            }
            filtroCiclo.add(optF);
            inscCiclo.add(optM);
        });

        filtroGrado.innerHTML = '<option value="">Todos los grados</option>';
        inscGrado.innerHTML = '<option value="">Selecciona grado...</option>';
        grados.forEach((g) => {
            filtroGrado.add(new Option(g.nombre, g.id_grado));
            inscGrado.add(new Option(g.nombre, g.id_grado));
        });

        inscAlumno.innerHTML = '<option value="">Selecciona alumno...</option>';
        alumnos.forEach((a) => {
            inscAlumno.add(new Option(`${a.apellido_paterno} ${a.apellido_materno} ${a.nombre} (${a.curp})`, a.id_alumno));
        });

        populateGrupoSelect(filtroGrupo, filtroGrado.value, 'Todos los grupos');
        populateGrupoSelect(inscGrupo, inscGrado.value, 'Selecciona grupo...');
    };

    const renderTable = (items) => {
        itemsCache = items;
        const rows = items.map((i) => {
            const badgeClass = i.estado === 'ACTIVA' ? 'bg-success' : (i.estado === 'BAJA' ? 'bg-danger' : 'bg-warning text-dark');
            const actions = `
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary btn-edit" data-id="${Number(i.id_inscripcion)}" title="Editar">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" data-id="${Number(i.id_inscripcion)}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>`;
            return [
                escapeHtml(i.ciclo_nombre),
                `<code>${escapeHtml(i.curp)}</code>`,
                escapeHtml(i.alumno_nombre),
                `${escapeHtml(i.grado_nombre)} "${escapeHtml(i.grupo_nombre)}"`,
                escapeHtml(i.fecha_inscripcion),
                `<span class="badge ${badgeClass}">${escapeHtml(i.estado)}</span>`,
                actions
            ];
        });

        if (!dt) {
            dt = $('#tablaInscripciones').DataTable({
                data: rows,
                language: DT_LANG_ES,
                order: [[2, 'asc']],
                columnDefs: [{ targets: 6, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadInscripciones = async () => {
        try {
            const res = await Api.get('api/inscripciones/list', {
                id_ciclo: filtroCiclo.value,
                id_grado: filtroGrado.value,
                id_grupo: filtroGrupo.value
            });
            renderTable(res.data.items || []);
        } catch (err) {
            Notify.error(err.message);
        }
    };

    filtroGrado.addEventListener('change', () => {
        populateGrupoSelect(filtroGrupo, filtroGrado.value, 'Todos los grupos');
        loadInscripciones();
    });
    filtroCiclo.addEventListener('change', loadInscripciones);
    filtroGrupo.addEventListener('change', loadInscripciones);

    inscGrado.addEventListener('change', () => {
        populateGrupoSelect(inscGrupo, inscGrado.value, 'Selecciona grupo...');
    });

    document.getElementById('btnNuevaInscripcion').addEventListener('click', () => {
        form.reset();
        document.getElementById('inscripcionId').value = '';
        document.getElementById('wrapAlumnoCiclo').classList.remove('d-none');
        document.getElementById('wrapAlumnoReadonly').classList.add('d-none');
        inscCiclo.required = true;
        inscAlumno.required = true;
        document.getElementById('inscFecha').value = new Date().toISOString().slice(0, 10);
        document.getElementById('inscEstado').value = 'ACTIVA';
        populateGrupoSelect(inscGrupo, inscGrado.value, 'Selecciona grupo...');
        document.getElementById('modalInscripcionTitle').textContent = 'Nueva Inscripción';
        modal.show();
    });

    document.querySelector('#tablaInscripciones tbody').addEventListener('click', async (e) => {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            const id = Number(editBtn.dataset.id);
            const item = itemsCache.find((x) => Number(x.id_inscripcion) === id);
            if (!item) return;

            document.getElementById('inscripcionId').value = item.id_inscripcion;
            document.getElementById('wrapAlumnoCiclo').classList.add('d-none');
            document.getElementById('wrapAlumnoReadonly').classList.remove('d-none');
            inscCiclo.required = false;
            inscAlumno.required = false;
            document.getElementById('inscAlumnoInfo').value = `${item.alumno_nombre} (${item.curp}) — ${item.ciclo_nombre}`;

            inscGrado.value = item.id_grado;
            populateGrupoSelect(inscGrupo, item.id_grado, 'Selecciona grupo...');
            inscGrupo.value = item.id_grupo;
            document.getElementById('inscFecha').value = item.fecha_inscripcion;
            document.getElementById('inscEstado').value = item.estado;
            document.getElementById('modalInscripcionTitle').textContent = 'Editar Inscripción';
            modal.show();
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            const id = Number(delBtn.dataset.id);
            const ok = await Notify.confirm('¿Deseas eliminar esta inscripción?', 'Eliminar inscripción', 'Sí, eliminar');
            if (!ok) return;

            try {
                const res = await Api.delete('api/inscripciones/delete', { id_inscripcion: id });
                Notify.success(res.message);
                await loadInscripciones();
            } catch (err) {
                Notify.error(err.message);
            }
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('inscripcionId').value.trim();

        try {
            let res;
            if (id) {
                res = await Api.put('api/inscripciones/update', {
                    id_inscripcion: Number(id),
                    id_grupo: Number(inscGrupo.value),
                    fecha_inscripcion: document.getElementById('inscFecha').value,
                    estado: document.getElementById('inscEstado').value
                });
            } else {
                res = await Api.post('api/inscripciones/store', {
                    id_ciclo: Number(inscCiclo.value),
                    id_alumno: Number(inscAlumno.value),
                    id_grupo: Number(inscGrupo.value),
                    fecha_inscripcion: document.getElementById('inscFecha').value,
                    estado: document.getElementById('inscEstado').value
                });
            }
            modal.hide();
            Notify.success(res.message);
            await loadInscripciones();
        } catch (err) {
            Notify.error(err.message);
        }
    });

    onViewReady(async () => {
        try {
            await loadCatalogs();
            await loadInscripciones();
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();
