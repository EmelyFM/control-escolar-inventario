(function () {
    'use strict';

    const root = document.getElementById('dashboardRoot');
    if (!root) return;

    const rol = root.dataset.rol;
    let chartLeft = null;
    let chartRight = null;

    const renderAdminDashboard = (resumen) => {
        const kpis = resumen.kpis || {};
        const stats = resumen.estadisticas || {};
        const resStats = stats.resumen || {};

        document.getElementById('kpiAdminAlumnos').textContent = kpis.total_alumnos ?? 0;
        document.getElementById('kpiAdminDocentes').textContent = kpis.total_docentes ?? 0;
        document.getElementById('kpiAdminInscripciones').textContent = kpis.total_inscripciones ?? 0;
        document.getElementById('kpiAdminIncidencias').textContent = kpis.incidencias_pendientes ?? 0;
        document.getElementById('kpiAdminPromedio').textContent = resStats.promedio_general !== null && resStats.promedio_general !== undefined
            ? Number(resStats.promedio_general).toFixed(2)
            : 'N/A';

        if (chartLeft) chartLeft.destroy();
        chartLeft = new Chart(document.getElementById('dashChartLeft'), {
            type: 'doughnut',
            data: {
                labels: ['Aprobados', 'Reprobados'],
                datasets: [{
                    data: [resStats.aprobados || 0, resStats.reprobados || 0],
                    backgroundColor: ['#1E7E34', '#DC2626']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        const grupos = stats.por_grupo || [];
        if (chartRight) chartRight.destroy();
        chartRight = new Chart(document.getElementById('dashChartRight'), {
            type: 'bar',
            data: {
                labels: grupos.map((g) => g.etiqueta),
                datasets: [
                    { label: 'Aprobados', data: grupos.map((g) => g.aprobados), backgroundColor: '#1E7E34' },
                    { label: 'Reprobados', data: grupos.map((g) => g.reprobados), backgroundColor: '#DC2626' }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    };

    const renderDocenteDashboard = (resumen) => {
        const infoEl = document.getElementById('docenteListaHoyInfo');
        if (!resumen || !resumen.asignacion) {
            if (infoEl) infoEl.textContent = 'Sin grupo titular asignado';
            document.getElementById('kpiDocAlumnos').textContent = '0';
            document.getElementById('kpiDocActividades').textContent = '0';
            document.getElementById('kpiDocAprobados').textContent = '0';
            document.getElementById('kpiDocPromedio').textContent = 'N/A';
            return;
        }

        if (infoEl) {
            infoEl.innerHTML = resumen.lista_hoy_guardada
                ? '<span class="text-success fw-semibold">Pase de lista de hoy completado</span>'
                : '<span class="text-warning fw-semibold">Pase de lista de hoy pendiente</span>';
        }

        const stats = resumen.estadisticas || {};
        const resStats = stats.resumen || {};
        const asist = resumen.asistencias || {};

        document.getElementById('kpiDocAlumnos').textContent = resumen.total_alumnos ?? 0;
        document.getElementById('kpiDocActividades').textContent = resumen.total_actividades ?? 0;
        document.getElementById('kpiDocAprobados').textContent = resStats.aprobados ?? 0;
        document.getElementById('kpiDocPromedio').textContent = resStats.promedio_general !== null && resStats.promedio_general !== undefined
            ? Number(resStats.promedio_general).toFixed(2)
            : 'N/A';

        if (chartLeft) chartLeft.destroy();
        chartLeft = new Chart(document.getElementById('dashChartLeft'), {
            type: 'doughnut',
            data: {
                labels: ['Asistencias', 'Faltas', 'Retardos', 'Justificadas'],
                datasets: [{
                    data: [asist.asistencias || 0, asist.faltas || 0, asist.retardos || 0, asist.justificadas || 0],
                    backgroundColor: ['#1E7E34', '#DC2626', '#F59E0B', '#0EA5E9']
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        const materias = stats.por_materia || [];
        if (chartRight) chartRight.destroy();
        chartRight = new Chart(document.getElementById('dashChartRight'), {
            type: 'bar',
            data: {
                labels: materias.map((m) => m.nombre),
                datasets: [{
                    label: 'Promedio',
                    data: materias.map((m) => m.promedio),
                    backgroundColor: '#1B396A'
                }]
            },
            options: {
                responsive: true,
                scales: { y: { min: 0, max: 10 } }
            }
        });
    };

    onViewReady(async () => {
        try {
            const res = await Api.get('api/dashboard/resumen');
            if (rol === 'ADMIN') {
                renderAdminDashboard(res.data.resumen || {});
            } else {
                renderDocenteDashboard(res.data.resumen || null);
            }
        } catch (err) {
            Notify.error(err.message);
        }
    });
})();
