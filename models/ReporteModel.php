<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para boletas individuales, estadísticas y dashboard.
 */
final class ReporteModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Lista alumnos inscritos con su promedio general real calculado desde MySQL para emisión de boletas.
     */
    public function getAlumnosParaBoletas(?int $idCiclo = null, ?int $idGrupo = null, ?int $idDocente = null): array
    {
        $clauses = ["i.estado = 'ACTIVA'"];
        $params = [];

        if ($idCiclo !== null) {
            $clauses[] = 'i.id_ciclo = :id_ciclo';
            $params[':id_ciclo'] = $idCiclo;
        }
        if ($idGrupo !== null) {
            $clauses[] = 'i.id_grupo = :id_grupo';
            $params[':id_grupo'] = $idGrupo;
        }
        if ($idDocente !== null) {
            $clauses[] = 'ad.id_docente = :id_docente AND ad.activo = 1';
            $params[':id_docente'] = $idDocente;
        }

        $whereSql = implode(' AND ', $clauses);

        $sql = "SELECT
                    i.id_inscripcion,
                    i.id_grupo,
                    i.id_ciclo,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    gr.nombre AS grado_nombre,
                    g.nombre AS grupo_nombre,
                    c.nombre AS ciclo_nombre
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                LEFT JOIN asignaciones_docentes ad ON ad.id_grupo = i.id_grupo AND ad.id_ciclo = i.id_ciclo AND ad.activo = 1
                WHERE {$whereSql}
                ORDER BY c.fecha_inicio DESC, gr.numero_grado ASC, g.nombre ASC, a.apellido_paterno ASC, a.apellido_materno ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $boleta = $this->getDatosBoleta((int) $row['id_inscripcion']);
            $row['promedio_general'] = $boleta ? $boleta['promedio_general'] : null;
            $row['resultado_final'] = $boleta ? $boleta['resultado_final'] : 'SIN CALIFICACIONES';
        }

        return $rows;
    }

    /**
     * Obtiene toda la información académica real de un alumno inscrito para construir su boleta PDF.
     */
    public function getDatosBoleta(int $idInscripcion): ?array
    {
        $sqlHeader = "SELECT
                        i.id_inscripcion,
                        i.id_alumno,
                        i.id_grupo,
                        i.id_ciclo,
                        i.estado AS estado_inscripcion,
                        a.curp,
                        CONCAT_WS(' ', a.nombre, a.apellido_paterno, a.apellido_materno) AS alumno_nombre,
                        g.id_grado,
                        g.nombre AS grupo_nombre,
                        gr.numero_grado,
                        gr.nombre AS grado_nombre,
                        c.nombre AS ciclo_nombre,
                        CONCAT_WS(' ', d.nombre, d.apellido_paterno, d.apellido_materno) AS docente_nombre
                      FROM inscripciones i
                      INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                      INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                      INNER JOIN grados gr ON gr.id_grado = g.id_grado
                      INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                      LEFT JOIN asignaciones_docentes ad ON ad.id_grupo = i.id_grupo AND ad.id_ciclo = i.id_ciclo AND ad.activo = 1
                      LEFT JOIN docentes d ON d.id_docente = ad.id_docente
                      WHERE i.id_inscripcion = :id
                      LIMIT 1";

        $stmt = $this->db->prepare($sqlHeader);
        $stmt->execute([':id' => $idInscripcion]);
        $header = $stmt->fetch();
        if (!$header) {
            return null;
        }

        $stmtPeriodos = $this->db->prepare(
            "SELECT id_periodo, numero_periodo, nombre
             FROM periodos_evaluacion
             WHERE id_ciclo = :id_ciclo
             ORDER BY numero_periodo ASC"
        );
        $stmtPeriodos->execute([':id_ciclo' => (int) $header['id_ciclo']]);
        $periodos = $stmtPeriodos->fetchAll();

        $stmtMaterias = $this->db->prepare(
            "SELECT id_materia, clave, nombre
             FROM materias
             WHERE id_grado = :id_grado AND activo = 1
             ORDER BY nombre ASC"
        );
        $stmtMaterias->execute([':id_grado' => (int) $header['id_grado']]);
        $materias = $stmtMaterias->fetchAll();

        $stmtCalifs = $this->db->prepare(
            "SELECT
                act.id_materia,
                act.id_periodo,
                act.ponderacion,
                cal.calificacion
             FROM calificaciones cal
             INNER JOIN actividades act ON act.id_actividad = cal.id_actividad
             WHERE cal.id_inscripcion = :id_inscripcion"
        );
        $stmtCalifs->execute([':id_inscripcion' => $idInscripcion]);

        $grouped = [];
        foreach ($stmtCalifs->fetchAll() as $row) {
            $idMat = (int) $row['id_materia'];
            $idPer = (int) $row['id_periodo'];
            $grouped[$idMat][$idPer][] = [
                'calificacion' => (float) $row['calificacion'],
                'ponderacion'  => (float) $row['ponderacion'],
            ];
        }

        $materiasDetalle = [];
        $promediosMaterias = [];
        $aprobadas = 0;
        $reprobadas = 0;

        foreach ($materias as $mat) {
            $idMat = (int) $mat['id_materia'];
            $porPeriodo = [];
            $notasPeriodos = [];

            foreach ($periodos as $per) {
                $idPer = (int) $per['id_periodo'];
                $calc = CalificacionModel::calcularPromedio($grouped[$idMat][$idPer] ?? []);
                $porPeriodo[$idPer] = $calc['promedio'];
                if ($calc['promedio'] !== null) {
                    $notasPeriodos[] = $calc['promedio'];
                }
            }

            $promedioMateria = $notasPeriodos !== []
                ? round(array_sum($notasPeriodos) / count($notasPeriodos), 2)
                : null;

            $estadoMateria = 'S/C';
            if ($promedioMateria !== null) {
                $promediosMaterias[] = $promedioMateria;
                if ($promedioMateria >= MIN_PASSING_GRADE) {
                    $estadoMateria = 'APROBADA';
                    $aprobadas++;
                } else {
                    $estadoMateria = 'REPROBADA';
                    $reprobadas++;
                }
            }

            $materiasDetalle[] = [
                'id_materia'     => $idMat,
                'clave'          => $mat['clave'],
                'nombre'         => $mat['nombre'],
                'periodos'       => $porPeriodo,
                'promedio_final' => $promedioMateria,
                'estado'         => $estadoMateria,
            ];
        }

        $promedioGeneral = $promediosMaterias !== []
            ? round(array_sum($promediosMaterias) / count($promediosMaterias), 2)
            : null;

        $resultadoFinal = 'SIN CALIFICACIONES';
        if ($promedioGeneral !== null) {
            $resultadoFinal = $reprobadas > 0 ? 'REPROBADO' : 'APROBADO';
        }

        return [
            'alumno'             => $header,
            'periodos'           => $periodos,
            'materias'           => $materiasDetalle,
            'promedio_general'   => $promedioGeneral,
            'materias_aprobadas' => $aprobadas,
            'materias_reprobadas'=> $reprobadas,
            'resultado_final'    => $resultadoFinal,
        ];
    }

    /**
     * Calcula estadísticas reales de aprobación y reprobación por grupo, grado, ciclo y período (RF-01).
     */
    public function getEstadisticasAprobacion(array $filters = []): array
    {
        $idCiclo = !empty($filters['id_ciclo']) ? (int) $filters['id_ciclo'] : null;
        if ($idCiclo === null) {
            $rowCiclo = $this->db->query("SELECT id_ciclo FROM ciclos_escolares WHERE activo = 1 LIMIT 1")->fetch();
            $idCiclo = $rowCiclo ? (int) $rowCiclo['id_ciclo'] : null;
        }

        $clauses = ["i.estado = 'ACTIVA'"];
        $params = [];

        if ($idCiclo !== null) {
            $clauses[] = 'i.id_ciclo = :id_ciclo';
            $params[':id_ciclo'] = $idCiclo;
        }
        if (!empty($filters['id_grado'])) {
            $clauses[] = 'gr.id_grado = :id_grado';
            $params[':id_grado'] = (int) $filters['id_grado'];
        }
        if (!empty($filters['id_grupo'])) {
            $clauses[] = 'g.id_grupo = :id_grupo';
            $params[':id_grupo'] = (int) $filters['id_grupo'];
        }
        if (!empty($filters['id_periodo'])) {
            $clauses[] = 'act.id_periodo = :id_periodo';
            $params[':id_periodo'] = (int) $filters['id_periodo'];
        }

        $whereSql = implode(' AND ', $clauses);

        $sql = "SELECT
                    i.id_inscripcion,
                    g.id_grupo,
                    g.nombre AS grupo_nombre,
                    gr.id_grado,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    m.id_materia,
                    m.clave AS materia_clave,
                    m.nombre AS materia_nombre,
                    act.id_periodo,
                    act.ponderacion,
                    cal.calificacion
                FROM calificaciones cal
                INNER JOIN inscripciones i ON i.id_inscripcion = cal.id_inscripcion
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN actividades act ON act.id_actividad = cal.id_actividad
                INNER JOIN materias m ON m.id_materia = act.id_materia
                WHERE {$whereSql}
                ORDER BY gr.numero_grado ASC, g.nombre ASC, m.nombre ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $alumnosMeta = [];
        $gruposMeta = [];
        $gradosMeta = [];
        $materiasMeta = [];
        $alumnoMatPer = [];

        foreach ($rows as $r) {
            $idInsc = (int) $r['id_inscripcion'];
            $idGrupo = (int) $r['id_grupo'];
            $idGrado = (int) $r['id_grado'];
            $idMat = (int) $r['id_materia'];
            $idPer = (int) $r['id_periodo'];

            $alumnosMeta[$idInsc] = [
                'id_grupo' => $idGrupo,
                'id_grado' => $idGrado,
            ];
            $gruposMeta[$idGrupo] = [
                'id_grupo'     => $idGrupo,
                'numero_grado' => (int) $r['numero_grado'],
                'etiqueta'     => $r['grado_nombre'] . ' "' . $r['grupo_nombre'] . '"',
            ];
            $gradosMeta[$idGrado] = [
                'id_grado'     => $idGrado,
                'numero_grado' => (int) $r['numero_grado'],
                'etiqueta'     => $r['grado_nombre'],
            ];
            $materiasMeta[$idMat] = [
                'id_materia' => $idMat,
                'clave'      => $r['materia_clave'],
                'nombre'     => $r['materia_nombre'],
            ];

            $alumnoMatPer[$idInsc][$idMat][$idPer][] = [
                'calificacion' => (float) $r['calificacion'],
                'ponderacion'  => (float) $r['ponderacion'],
            ];
        }

        $aprobadosTotal = 0;
        $reprobadosTotal = 0;
        $promediosAlumnos = [];

        $grupoStats = [];
        $gradoStats = [];
        $materiaStats = [];

        foreach ($alumnoMatPer as $idInsc => $materiasMap) {
            $promsMatAlumno = [];
            $tieneReprobada = false;

            foreach ($materiasMap as $idMat => $periodosMap) {
                $promsPer = [];
                foreach ($periodosMap as $items) {
                    $calc = CalificacionModel::calcularPromedio($items);
                    if ($calc['promedio'] !== null) {
                        $promsPer[] = $calc['promedio'];
                    }
                }
                if ($promsPer === []) {
                    continue;
                }
                $promMat = round(array_sum($promsPer) / count($promsPer), 2);
                $promsMatAlumno[] = $promMat;

                if (!isset($materiaStats[$idMat])) {
                    $materiaStats[$idMat] = ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
                }
                $materiaStats[$idMat]['promedios'][] = $promMat;
                if ($promMat >= MIN_PASSING_GRADE) {
                    $materiaStats[$idMat]['aprobados']++;
                } else {
                    $materiaStats[$idMat]['reprobados']++;
                    $tieneReprobada = true;
                }
            }

            if ($promsMatAlumno === []) {
                continue;
            }

            $promAlumno = round(array_sum($promsMatAlumno) / count($promsMatAlumno), 2);
            $promediosAlumnos[] = $promAlumno;
            $esAprobado = !$tieneReprobada && $promAlumno >= MIN_PASSING_GRADE;

            if ($esAprobado) {
                $aprobadosTotal++;
            } else {
                $reprobadosTotal++;
            }

            $idGrupo = $alumnosMeta[$idInsc]['id_grupo'];
            $idGrado = $alumnosMeta[$idInsc]['id_grado'];

            if (!isset($grupoStats[$idGrupo])) {
                $grupoStats[$idGrupo] = ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
            }
            $grupoStats[$idGrupo]['promedios'][] = $promAlumno;
            $grupoStats[$idGrupo][$esAprobado ? 'aprobados' : 'reprobados']++;

            if (!isset($gradoStats[$idGrado])) {
                $gradoStats[$idGrado] = ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
            }
            $gradoStats[$idGrado]['promedios'][] = $promAlumno;
            $gradoStats[$idGrado][$esAprobado ? 'aprobados' : 'reprobados']++;
        }

        $totalEvaluados = $aprobadosTotal + $reprobadosTotal;
        $resumen = [
            'total_evaluados'        => $totalEvaluados,
            'aprobados'              => $aprobadosTotal,
            'reprobados'             => $reprobadosTotal,
            'porcentaje_aprobacion'  => $totalEvaluados > 0 ? round(($aprobadosTotal / $totalEvaluados) * 100, 1) : 0.0,
            'porcentaje_reprobacion' => $totalEvaluados > 0 ? round(($reprobadosTotal / $totalEvaluados) * 100, 1) : 0.0,
            'promedio_general'       => $promediosAlumnos !== [] ? round(array_sum($promediosAlumnos) / count($promediosAlumnos), 2) : null,
        ];

        $porGrupo = [];
        foreach ($gruposMeta as $idG => $meta) {
            $st = $grupoStats[$idG] ?? ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
            $porGrupo[] = [
                'id_grupo'   => $idG,
                'etiqueta'   => $meta['etiqueta'],
                'aprobados'  => $st['aprobados'],
                'reprobados' => $st['reprobados'],
                'promedio'   => $st['promedios'] !== [] ? round(array_sum($st['promedios']) / count($st['promedios']), 2) : 0.0,
            ];
        }

        $porGrado = [];
        foreach ($gradosMeta as $idGr => $meta) {
            $st = $gradoStats[$idGr] ?? ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
            $porGrado[] = [
                'id_grado'   => $idGr,
                'etiqueta'   => $meta['etiqueta'],
                'aprobados'  => $st['aprobados'],
                'reprobados' => $st['reprobados'],
                'promedio'   => $st['promedios'] !== [] ? round(array_sum($st['promedios']) / count($st['promedios']), 2) : 0.0,
            ];
        }

        $porMateria = [];
        foreach ($materiasMeta as $idM => $meta) {
            $st = $materiaStats[$idM] ?? ['aprobados' => 0, 'reprobados' => 0, 'promedios' => []];
            $porMateria[] = [
                'id_materia' => $idM,
                'clave'      => $meta['clave'],
                'nombre'     => $meta['nombre'],
                'aprobados'  => $st['aprobados'],
                'reprobados' => $st['reprobados'],
                'promedio'   => $st['promedios'] !== [] ? round(array_sum($st['promedios']) / count($st['promedios']), 2) : 0.0,
            ];
        }

        return [
            'resumen'     => $resumen,
            'por_grupo'   => $porGrupo,
            'por_grado'   => $porGrado,
            'por_materia' => $porMateria,
        ];
    }

    /**
     * Obtiene indicadores reales del ciclo activo para el Dashboard del Administrador.
     */
    public function getDashboardAdmin(): array
    {
        $totalAlumnos = (int) $this->db->query("SELECT COUNT(*) FROM alumnos WHERE activo = 1")->fetchColumn();
        $totalDocentes = (int) $this->db->query("SELECT COUNT(*) FROM docentes WHERE activo = 1")->fetchColumn();
        $totalGrupos = (int) $this->db->query("SELECT COUNT(*) FROM grupos WHERE activo = 1")->fetchColumn();

        $totalInscripciones = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM inscripciones i
             INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo AND c.activo = 1
             WHERE i.estado = 'ACTIVA'"
        )->fetchColumn();

        $incidenciasAbiertas = (int) $this->db->query(
            "SELECT COUNT(*)
             FROM incidencias inc
             INNER JOIN ciclos_escolares c ON c.id_ciclo = inc.id_ciclo AND c.activo = 1
             WHERE inc.estado IN ('ABIERTA', 'EN_SEGUIMIENTO')"
        )->fetchColumn();

        $stmtAsist = $this->db->query(
            "SELECT
                COALESCE(SUM(a.estado = 'ASISTENCIA'), 0) AS asistencias,
                COALESCE(SUM(a.estado = 'FALTA'), 0) AS faltas,
                COALESCE(SUM(a.estado = 'RETARDO'), 0) AS retardos,
                COALESCE(SUM(a.estado = 'JUSTIFICADA'), 0) AS justificadas
             FROM asistencias a
             INNER JOIN inscripciones i ON i.id_inscripcion = a.id_inscripcion
             INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo AND c.activo = 1"
        );
        $asistencias = $stmtAsist->fetch() ?: [];

        return [
            'kpis' => [
                'total_alumnos'         => $totalAlumnos,
                'total_docentes'        => $totalDocentes,
                'total_grupos'          => $totalGrupos,
                'total_inscripciones'   => $totalInscripciones,
                'incidencias_pendientes'=> $incidenciasAbiertas,
            ],
            'asistencias'  => [
                'asistencias'  => (int) ($asistencias['asistencias'] ?? 0),
                'faltas'       => (int) ($asistencias['faltas'] ?? 0),
                'retardos'     => (int) ($asistencias['retardos'] ?? 0),
                'justificadas' => (int) ($asistencias['justificadas'] ?? 0),
            ],
            'estadisticas' => $this->getEstadisticasAprobacion([]),
        ];
    }

    /**
     * Obtiene indicadores reales del grupo titular asignado para el Dashboard del Docente.
     */
    public function getDashboardDocente(int $idDocente): array
    {
        $docenteModel = new DocenteModel($this->db);
        $asignacion = $docenteModel->getAsignacionActivaByDocente($idDocente);

        if (!$asignacion) {
            return [
                'asignacion'         => null,
                'total_alumnos'      => 0,
                'lista_hoy_guardada' => false,
                'total_actividades'  => 0,
                'asistencias'        => ['asistencias' => 0, 'faltas' => 0, 'retardos' => 0, 'justificadas' => 0],
                'estadisticas'       => ['resumen' => ['total_evaluados' => 0, 'aprobados' => 0, 'reprobados' => 0, 'promedio_general' => null], 'por_materia' => []],
            ];
        }

        $idGrupo = (int) $asignacion['id_grupo'];
        $idCiclo = (int) $asignacion['id_ciclo'];
        $idAsignacion = (int) $asignacion['id_asignacion'];

        $stmtAl = $this->db->prepare(
            "SELECT COUNT(*) FROM inscripciones i
             INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
             WHERE i.id_grupo = :id_grupo AND i.id_ciclo = :id_ciclo AND i.estado = 'ACTIVA'"
        );
        $stmtAl->execute([':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo]);
        $totalAlumnos = (int) $stmtAl->fetchColumn();

        $asistenciaModel = new AsistenciaModel($this->db);
        $listaHoy = $asistenciaModel->grupoTieneListaEnFecha($idGrupo, $idCiclo, date('Y-m-d'));

        $stmtAct = $this->db->prepare("SELECT COUNT(*) FROM actividades WHERE id_asignacion = :id_asignacion");
        $stmtAct->execute([':id_asignacion' => $idAsignacion]);
        $totalActividades = (int) $stmtAct->fetchColumn();

        $stmtAsist = $this->db->prepare(
            "SELECT
                COALESCE(SUM(a.estado = 'ASISTENCIA'), 0) AS asistencias,
                COALESCE(SUM(a.estado = 'FALTA'), 0) AS faltas,
                COALESCE(SUM(a.estado = 'RETARDO'), 0) AS retardos,
                COALESCE(SUM(a.estado = 'JUSTIFICADA'), 0) AS justificadas
             FROM asistencias a
             INNER JOIN inscripciones i ON i.id_inscripcion = a.id_inscripcion
             WHERE i.id_grupo = :id_grupo AND i.id_ciclo = :id_ciclo"
        );
        $stmtAsist->execute([':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo]);
        $asist = $stmtAsist->fetch() ?: [];

        return [
            'asignacion'         => $asignacion,
            'total_alumnos'      => $totalAlumnos,
            'lista_hoy_guardada' => $listaHoy,
            'total_actividades'  => $totalActividades,
            'asistencias'        => [
                'asistencias'  => (int) ($asist['asistencias'] ?? 0),
                'faltas'       => (int) ($asist['faltas'] ?? 0),
                'retardos'     => (int) ($asist['retardos'] ?? 0),
                'justificadas' => (int) ($asist['justificadas'] ?? 0),
            ],
            'estadisticas'       => $this->getEstadisticasAprobacion([
                'id_ciclo' => $idCiclo,
                'id_grupo' => $idGrupo,
            ]),
        ];
    }
}
