(function () {
    'use strict';

    const cardBoletas = document.getElementById('cardBoletas');
    if (!cardBoletas) return;

    const isAdmin = cardBoletas.dataset.isAdmin === '1';
    const filtroCiclo = document.getElementById('filtroCicloBoleta');
    const filtroGrupo = document.getElementById('filtroGrupoBoleta');
    let dt = null;

    const loadCatalogs = async () => {
        if (!isAdmin) return;
        const [ciclosRes, gruposRes] = await Promise.all([
            Api.get('api/ciclos/list'),
            Api.get('api/grupos/list')
        ]);

        filtroCiclo.innerHTML = '<option value="">Todos los ciclos</option>';
        (ciclosRes.data.items || []).forEach((c) => {
            const opt = new Option(Number(c.activo) === 1 ? `${c.nombre} (Activo)` : c.nombre, c.id_ciclo);
            if (Number(c.activo) === 1) opt.selected = true;
            filtroCiclo.add(opt);
        });

        filtroGrupo.innerHTML = '<option value="">Todos los grupos</option>';
        (gruposRes.data.items || []).forEach((g) => {
            filtroGrupo.add(new Option(`${g.grado_nombre} "${g.nombre}"`, g.id_grupo));
        });
    };

    const renderTable = (items) => {
        const rows = items.map((b) => {
            const prom = b.promedio_general !== null && b.promedio_general !== undefined
                ? `<strong>${Number(b.promedio_general).toFixed(2)}</strong>`
                : '<span class="text-muted">N/A</span>';
            const resClass = b.resultado_final === 'APROBADO'
                ? 'bg-success'
                : (b.resultado_final === 'REPROBADO' ? 'bg-danger' : 'bg-secondary');
            return [
                escapeHtml(b.ciclo_nombre),
                `<code>${escapeHtml(b.curp)}</code>`,
                escapeHtml(b.alumno_nombre),
                `${escapeHtml(b.grado_nombre)} "${escapeHtml(b.grupo_nombre)}"`,
                prom,
                `<span class="badge ${resClass}">${escapeHtml(b.resultado_final)}</span>`,
                `<button type="button" class="btn btn-outline-danger btn-sm btn-boleta-pdf" data-id="${Number(b.id_inscripcion)}">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i>Boleta PDF
                 </button>`
            ];
        });

        if (!dt) {
            dt = $('#tablaBoletas').DataTable({
                data: rows,
                language: DT_LANG_ES,
                order: [[2, 'asc']],
                columnDefs: [{ targets: 6, orderable: false, className: 'text-end' }]
            });
        } else {
            dt.clear().rows.add(rows).draw();
        }
    };

    const loadBoletas = async () => {
        try {
            const params = isAdmin ? { id_ciclo: filtroCiclo.value, id_grupo: filtroGrupo.value } : null;
            const res = await Api.get('api/reportes/boletas', params);
            renderTable(res.data.items || []);
        } catch (err) {
            Notify.error(err.message);
        }
    };

    if (isAdmin) {
        filtroCiclo.addEventListener('change', loadBoletas);
        filtroGrupo.addEventListener('change', loadBoletas);
    }

    document.querySelector('#tablaBoletas tbody').addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-boleta-pdf');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>PDF...';
        try {
            await Api.download('api/reportes/boleta-pdf', { id_inscripcion: id }, `boleta_${id}.pdf`);
        } catch (err) {
            Notify.error(err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    });

    onViewReady(async () => {
        try {
            await loadCatalogs();
            await loadBoletas();
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();

(function () {
    'use strict';

    const statsRoot = document.getElementById('cardStatsRoot');
    if (!statsRoot) return;

    const selCiclo = document.getElementById('statsCiclo');
    const selGrado = document.getElementById('statsGrado');
    const selGrupo = document.getElementById('statsGrupo');
    const selPeriodo = document.getElementById('statsPeriodo');
    const emptyMsg = document.getElementById('statsEmptyMsg');
    const tbodyMaterias = document.getElementById('tbodyStatsMaterias');

    let gruposCache = [];
    let periodosCache = [];
    let chartGlobal = null;
    let chartGrupos = null;
    let chartMaterias = null;

    const populateGrupos = () => {
        const idGrado = selGrado.value;
        selGrupo.innerHTML = '<option value="">Todos los grupos</option>';
        gruposCache
            .filter((g) => !idGrado || Number(g.id_grado) === Number(idGrado))
            .forEach((g) => {
                selGrupo.add(new Option(`${g.grado_nombre} "${g.nombre}"`, g.id_grupo));
            });
    };

    const populatePeriodos = () => {
        const idCiclo = selCiclo.value;
        selPeriodo.innerHTML = '<option value="">Todos los períodos</option>';
        periodosCache
            .filter((p) => !idCiclo || Number(p.id_ciclo) === Number(idCiclo))
            .forEach((p) => {
                selPeriodo.add(new Option(p.nombre, p.id_periodo));
            });
    };

    const loadStatsCatalogs = async () => {
        const [ciclosRes, gradosRes, gruposRes, periodosRes] = await Promise.all([
            Api.get('api/ciclos/list'),
            Api.get('api/grados/list'),
            Api.get('api/grupos/list'),
            Api.get('api/periodos/list')
        ]);

        gruposCache = gruposRes.data.items || [];
        periodosCache = periodosRes.data.items || [];

        selCiclo.innerHTML = '';
        (ciclosRes.data.items || []).forEach((c) => {
            const opt = new Option(Number(c.activo) === 1 ? `${c.nombre} (Activo)` : c.nombre, c.id_ciclo);
            if (Number(c.activo) === 1) opt.selected = true;
            selCiclo.add(opt);
        });

        selGrado.innerHTML = '<option value="">Todos los grados</option>';
        (gradosRes.data.items || []).forEach((g) => {
            selGrado.add(new Option(g.nombre, g.id_grado));
        });

        populateGrupos();
        populatePeriodos();
    };

    const renderStats = (data) => {
        const res = data.resumen || {};
        const porGrupo = data.por_grupo || [];
        const porMateria = data.por_materia || [];

        document.getElementById('statEvaluados').textContent = res.total_evaluados ?? 0;
        document.getElementById('statAprobados').textContent = res.aprobados ?? 0;
        document.getElementById('statPctAprob').textContent = `${res.porcentaje_aprobacion ?? 0}%`;
        document.getElementById('statReprobados').textContent = res.reprobados ?? 0;
        document.getElementById('statPctReprob').textContent = `${res.porcentaje_reprobacion ?? 0}%`;
        document.getElementById('statPromGeneral').textContent = res.promedio_general !== null && res.promedio_general !== undefined
            ? Number(res.promedio_general).toFixed(2)
            : 'N/A';

        emptyMsg.classList.toggle('d-none', (res.total_evaluados || 0) > 0);

        if (chartGlobal) chartGlobal.destroy();
        chartGlobal = new Chart(document.getElementById('chartGlobalStats'), {
            type: 'doughnut',
            data: {
                labels: ['Aprobados', 'Reprobados'],
                datasets: [{
                    data: [res.aprobados || 0, res.reprobados || 0],
                    backgroundColor: ['#1E7E34', '#DC2626']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        if (chartGrupos) chartGrupos.destroy();
        chartGrupos = new Chart(document.getElementById('chartGruposStats'), {
            type: 'bar',
            data: {
                labels: porGrupo.map((g) => g.etiqueta),
                datasets: [
                    { label: 'Aprobados', data: porGrupo.map((g) => g.aprobados), backgroundColor: '#1E7E34' },
                    { label: 'Reprobados', data: porGrupo.map((g) => g.reprobados), backgroundColor: '#DC2626' }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });

        if (chartMaterias) chartMaterias.destroy();
        chartMaterias = new Chart(document.getElementById('chartMateriasStats'), {
            type: 'bar',
            data: {
                labels: porMateria.map((m) => m.nombre),
                datasets: [{
                    label: 'Promedio',
                    data: porMateria.map((m) => m.promedio),
                    backgroundColor: '#1B396A'
                }]
            },
            options: {
                responsive: true,
                scales: { y: { min: 0, max: 10 } }
            }
        });

        tbodyMaterias.innerHTML = porMateria.length === 0
            ? '<tr><td colspan="4" class="text-center text-muted py-3">Sin datos para mostrar</td></tr>'
            : porMateria.map((m) => `
                <tr>
                    <td><code>${escapeHtml(m.clave)}</code> ${escapeHtml(m.nombre)}</td>
                    <td class="text-center"><span class="badge bg-success">${Number(m.aprobados)}</span></td>
                    <td class="text-center"><span class="badge bg-danger">${Number(m.reprobados)}</span></td>
                    <td class="text-end fw-bold">${Number(m.promedio).toFixed(2)}</td>
                </tr>
            `).join('');
    };

    const loadStats = async () => {
        try {
            const res = await Api.get('api/reportes/estadisticas', {
                id_ciclo: selCiclo.value,
                id_grado: selGrado.value,
                id_grupo: selGrupo.value,
                id_periodo: selPeriodo.value
            });
            renderStats(res.data || {});
        } catch (err) {
            Notify.error(err.message);
        }
    };

    selCiclo.addEventListener('change', () => {
        populatePeriodos();
        loadStats();
    });
    selGrado.addEventListener('change', () => {
        populateGrupos();
        loadStats();
    });
    selGrupo.addEventListener('change', loadStats);
    selPeriodo.addEventListener('change', loadStats);

    onViewReady(async () => {
        try {
            await loadStatsCatalogs();
            await loadStats();
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();
