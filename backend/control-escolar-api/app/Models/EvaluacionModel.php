<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Modelo de acceso a datos para períodos de evaluación y actividades académicas (RN-05, RN-09).
 */
final class EvaluacionModel extends BaseSchoolModel
{
    public function getPeriodos(?int $idCiclo = null): array
    {
        $sql = "SELECT
                    p.id_periodo,
                    p.id_ciclo,
                    p.numero_periodo,
                    p.nombre,
                    p.fecha_inicio,
                    p.fecha_fin,
                    p.activo,
                    c.nombre AS ciclo_nombre,
                    c.activo AS ciclo_activo,
                    (p.fecha_inicio = '1970-01-01') AS fechas_pendientes,
                    (p.activo = 1 AND c.activo = 1 AND p.fecha_inicio <> '1970-01-01' AND CURDATE() BETWEEN p.fecha_inicio AND p.fecha_fin) AS vigente_hoy,
                    (SELECT COUNT(*) FROM actividades a WHERE a.id_periodo = p.id_periodo) AS total_actividades
                FROM periodos_evaluacion p
                INNER JOIN ciclos_escolares c ON c.id_ciclo = p.id_ciclo
                WHERE 1=1";
        $params = [];

        if ($idCiclo !== null) {
            $sql .= " AND p.id_ciclo = ?";
            $params[] = $idCiclo;
        }
        $sql .= " ORDER BY c.fecha_inicio DESC, p.numero_periodo ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findPeriodoById(int $idPeriodo): ?array
    {
        $sql = "SELECT
                    p.*,
                    c.nombre AS ciclo_nombre,
                    c.activo AS ciclo_activo,
                    (p.fecha_inicio = '1970-01-01') AS fechas_pendientes,
                    (p.activo = 1 AND c.activo = 1 AND p.fecha_inicio <> '1970-01-01' AND CURDATE() BETWEEN p.fecha_inicio AND p.fecha_fin) AS vigente_hoy
                FROM periodos_evaluacion p
                INNER JOIN ciclos_escolares c ON c.id_ciclo = p.id_ciclo
                WHERE p.id_periodo = ?
                LIMIT 1";
        return $this->db->query($sql, [$idPeriodo])->getRowArray() ?: null;
    }

    public function existsNumeroPeriodo(int $idCiclo, int $numero, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM periodos_evaluacion WHERE id_ciclo = ? AND numero_periodo = ?";
        $params = [$idCiclo, $numero];

        if ($excludeId !== null) {
            $sql .= " AND id_periodo <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function createPeriodo(
        int $idCiclo,
        int $numero,
        string $nombre,
        string $fechaInicio,
        string $fechaFin,
        int $activo = 1
    ): int {
        $this->db->query(
            "INSERT INTO periodos_evaluacion (id_ciclo, numero_periodo, nombre, fecha_inicio, fecha_fin, activo)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$idCiclo, $numero, $nombre, $fechaInicio, $fechaFin, $activo ? 1 : 0]
        );
        return (int) $this->db->insertID();
    }

    public function updatePeriodo(
        int $idPeriodo,
        int $numero,
        string $nombre,
        string $fechaInicio,
        string $fechaFin,
        int $activo
    ): bool {
        return (bool) $this->db->query(
            "UPDATE periodos_evaluacion
             SET numero_periodo = ?,
                 nombre = ?,
                 fecha_inicio = ?,
                 fecha_fin = ?,
                 activo = ?
             WHERE id_periodo = ?",
            [$numero, $nombre, $fechaInicio, $fechaFin, $activo ? 1 : 0, $idPeriodo]
        );
    }

    public function periodoHasDependencies(int $idPeriodo): bool
    {
        $row = $this->db->query("SELECT COUNT(*) AS total FROM actividades WHERE id_periodo = ?", [$idPeriodo])->getRowArray();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function deletePeriodo(int $idPeriodo): bool
    {
        return (bool) $this->db->query("DELETE FROM periodos_evaluacion WHERE id_periodo = ?", [$idPeriodo]);
    }

    public function ensurePeriodosCiclo(int $idCiclo): void
    {
        if ($idCiclo <= 0) {
            return;
        }

        $plantilla = [
            1 => 'Trimestre 1',
            2 => 'Trimestre 2',
            3 => 'Trimestre 3',
        ];

        $refRow = $this->db->query(
            "SELECT c.id_ciclo
             FROM ciclos_escolares c
             INNER JOIN periodos_evaluacion p ON p.id_ciclo = c.id_ciclo
             WHERE c.id_ciclo <> ?
             GROUP BY c.id_ciclo, c.fecha_inicio
             ORDER BY c.fecha_inicio DESC, c.id_ciclo DESC
             LIMIT 1",
            [$idCiclo]
        )->getRowArray();

        $idCicloRef = (int) ($refRow['id_ciclo'] ?? 0);

        if ($idCicloRef > 0) {
            $rowsRef = $this->db->query(
                "SELECT numero_periodo, nombre
                 FROM periodos_evaluacion
                 WHERE id_ciclo = ?
                 ORDER BY numero_periodo ASC",
                [$idCicloRef]
            )->getResultArray();

            if ($rowsRef !== []) {
                $customPlantilla = [];
                foreach ($rowsRef as $r) {
                    $num = (int) $r['numero_periodo'];
                    $cleanName = trim((string) preg_replace('/\s*\(\d{4}-\d{4}\)\s*$/', '', (string) $r['nombre']));
                    $customPlantilla[$num] = $cleanName !== '' ? $cleanName : "Trimestre {$num}";
                }
                foreach ($plantilla as $defaultNum => $defaultName) {
                    if (!isset($customPlantilla[$defaultNum])) {
                        $customPlantilla[$defaultNum] = $defaultName;
                    }
                }
                ksort($customPlantilla);
                $plantilla = $customPlantilla;
            }
        }

        $actuales = $this->db->query(
            "SELECT id_periodo, numero_periodo, nombre
             FROM periodos_evaluacion
             WHERE id_ciclo = ?",
            [$idCiclo]
        )->getResultArray();

        $existentes = [];
        foreach ($actuales as $row) {
            $existentes[(int) $row['numero_periodo']] = $row;
        }

        foreach ($plantilla as $num => $nombreCanonico) {
            if (!isset($existentes[$num])) {
                $this->db->query(
                    "INSERT INTO periodos_evaluacion (id_ciclo, numero_periodo, nombre, fecha_inicio, fecha_fin, activo)
                     VALUES (?, ?, ?, '1970-01-01', '1970-01-01', 0)",
                    [$idCiclo, $num, $nombreCanonico]
                );
            } elseif ((string) $existentes[$num]['nombre'] !== $nombreCanonico) {
                $this->db->query(
                    "UPDATE periodos_evaluacion SET nombre = ? WHERE id_periodo = ?",
                    [$nombreCanonico, (int) $existentes[$num]['id_periodo']]
                );
            }
        }
    }

    /**
     * @return array{autorizado: bool, motivo: string, periodo: ?array}
     */
    public function validarPeriodoAutorizado(int $idPeriodo): array
    {
        $periodo = $this->findPeriodoById($idPeriodo);
        if (!$periodo) {
            return [
                'autorizado' => false,
                'motivo'     => 'El período de evaluación especificado no existe.',
                'periodo'    => null,
            ];
        }

        if ((int) $periodo['ciclo_activo'] !== 1) {
            return [
                'autorizado' => false,
                'motivo'     => 'El período pertenece a un ciclo escolar inactivo.',
                'periodo'    => $periodo,
            ];
        }

        if ((int) ($periodo['fechas_pendientes'] ?? 0) === 1) {
            return [
                'autorizado' => false,
                'motivo'     => 'La Dirección aún no ha configurado las fechas de inicio y fin de este período para el ciclo activo (RN-09).',
                'periodo'    => $periodo,
            ];
        }

        if ((int) $periodo['activo'] !== 1) {
            return [
                'autorizado' => false,
                'motivo'     => 'Este período de evaluación se encuentra cerrado por Dirección (RN-09).',
                'periodo'    => $periodo,
            ];
        }

        if ((int) $periodo['vigente_hoy'] !== 1) {
            return [
                'autorizado' => false,
                'motivo'     => "La fecha actual está fuera del rango autorizado ({$periodo['fecha_inicio']} al {$periodo['fecha_fin']}) para este período (RN-09).",
                'periodo'    => $periodo,
            ];
        }

        return [
            'autorizado' => true,
            'motivo'     => 'Período abierto y vigente.',
            'periodo'    => $periodo,
        ];
    }

    public function getActividades(array $filters): array
    {
        $clauses = ['1=1'];
        $params = [];

        if (!empty($filters['id_asignacion'])) {
            $clauses[] = 'act.id_asignacion = ?';
            $params[] = (int) $filters['id_asignacion'];
        }
        if (!empty($filters['id_materia'])) {
            $clauses[] = 'act.id_materia = ?';
            $params[] = (int) $filters['id_materia'];
        }
        if (!empty($filters['id_periodo'])) {
            $clauses[] = 'act.id_periodo = ?';
            $params[] = (int) $filters['id_periodo'];
        }
        if (!empty($filters['id_grupo'])) {
            $clauses[] = 'ad.id_grupo = ?';
            $params[] = (int) $filters['id_grupo'];
        }
        if (!empty($filters['id_ciclo'])) {
            $clauses[] = 'ad.id_ciclo = ?';
            $params[] = (int) $filters['id_ciclo'];
        }

        $whereSql = implode(' AND ', $clauses);

        $sql = "SELECT
                    act.id_actividad,
                    act.id_asignacion,
                    act.id_materia,
                    act.id_periodo,
                    act.tipo,
                    act.titulo,
                    act.descripcion,
                    act.ponderacion,
                    act.fecha_entrega,
                    m.clave AS materia_clave,
                    m.nombre AS materia_nombre,
                    p.numero_periodo,
                    p.nombre AS periodo_nombre,
                    p.activo AS periodo_activo,
                    (p.activo = 1 AND c.activo = 1 AND CURDATE() BETWEEN p.fecha_inicio AND p.fecha_fin) AS periodo_vigente,
                    (SELECT COUNT(*) FROM calificaciones cal WHERE cal.id_actividad = act.id_actividad) AS total_calificaciones
                FROM actividades act
                INNER JOIN asignaciones_docentes ad ON ad.id_asignacion = act.id_asignacion
                INNER JOIN ciclos_escolares c ON c.id_ciclo = ad.id_ciclo
                INNER JOIN materias m ON m.id_materia = act.id_materia
                INNER JOIN periodos_evaluacion p ON p.id_periodo = act.id_periodo
                WHERE {$whereSql}
                ORDER BY p.numero_periodo ASC, m.nombre ASC, act.fecha_entrega ASC, act.id_actividad ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findActividadById(int $idActividad): ?array
    {
        return $this->db->query("SELECT * FROM actividades WHERE id_actividad = ? LIMIT 1", [$idActividad])->getRowArray() ?: null;
    }

    public function createActividad(array $data): int
    {
        $this->db->query(
            "INSERT INTO actividades
                (id_asignacion, id_materia, id_periodo, tipo, titulo, descripcion, ponderacion, fecha_entrega)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                (int) $data['id_asignacion'],
                (int) $data['id_materia'],
                (int) $data['id_periodo'],
                $data['tipo'],
                $data['titulo'],
                $data['descripcion'],
                $data['ponderacion'],
                $data['fecha_entrega'],
            ]
        );
        return (int) $this->db->insertID();
    }

    public function updateActividad(int $idActividad, array $data): bool
    {
        return (bool) $this->db->query(
            "UPDATE actividades
             SET id_materia = ?,
                 id_periodo = ?,
                 tipo = ?,
                 titulo = ?,
                 descripcion = ?,
                 ponderacion = ?,
                 fecha_entrega = ?
             WHERE id_actividad = ?",
            [
                (int) $data['id_materia'],
                (int) $data['id_periodo'],
                $data['tipo'],
                $data['titulo'],
                $data['descripcion'],
                $data['ponderacion'],
                $data['fecha_entrega'],
                $idActividad,
            ]
        );
    }

    public function actividadHasCalificaciones(int $idActividad): bool
    {
        $row = $this->db->query("SELECT COUNT(*) AS total FROM calificaciones WHERE id_actividad = ?", [$idActividad])->getRowArray();
        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function deleteActividad(int $idActividad): bool
    {
        return (bool) $this->db->query("DELETE FROM actividades WHERE id_actividad = ?", [$idActividad]);
    }
}
