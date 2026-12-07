<?php

declare(strict_types=1);

namespace App\Models;

use Throwable;

/**
 * Modelo de acceso a datos para sábana de calificaciones y cálculo de promedios.
 */
final class CalificacionModel extends BaseSchoolModel
{
    /**
     * @param array<int, array{calificacion: float|string, ponderacion: float|string}> $items
     * @return array{promedio: ?float, estado: string}
     */
    public static function calcularPromedio(array $items): array
    {
        if ($items === []) {
            return ['promedio' => null, 'estado' => 'PENDIENTE'];
        }

        $minPassing = (float) env('MIN_PASSING_GRADE', 6.0);
        $sumWeighted = 0.0;
        $sumPond = 0.0;
        $sumSimple = 0.0;
        $count = 0;

        foreach ($items as $item) {
            $calif = (float) $item['calificacion'];
            $pond = (float) ($item['ponderacion'] ?? 0);
            $sumWeighted += ($calif * $pond);
            $sumPond += $pond;
            $sumSimple += $calif;
            $count++;
        }

        $promedio = $sumPond > 0.0
            ? round($sumWeighted / $sumPond, 2)
            : round($sumSimple / $count, 2);

        return [
            'promedio' => $promedio,
            'estado'   => $promedio >= $minPassing ? 'APROBADO' : 'REPROBADO',
        ];
    }

    public function getSabana(int $idGrupo, int $idCiclo, int $idMateria, int $idPeriodo): array
    {
        $alumnos = $this->db->query(
            "SELECT
                i.id_inscripcion,
                a.id_alumno,
                a.curp,
                CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre
             FROM inscripciones i
             INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
             WHERE i.id_grupo = ?
               AND i.id_ciclo = ?
               AND i.estado = 'ACTIVA'
             ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC",
            [$idGrupo, $idCiclo]
        )->getResultArray();

        $actividades = $this->db->query(
            "SELECT
                act.id_actividad,
                act.tipo,
                act.titulo,
                act.ponderacion,
                act.fecha_entrega
             FROM actividades act
             INNER JOIN asignaciones_docentes ad ON ad.id_asignacion = act.id_asignacion
             WHERE ad.id_grupo = ?
               AND ad.id_ciclo = ?
               AND act.id_materia = ?
               AND act.id_periodo = ?
             ORDER BY act.fecha_entrega ASC, act.id_actividad ASC",
            [$idGrupo, $idCiclo, $idMateria, $idPeriodo]
        )->getResultArray();

        $calMap = [];
        $promedios = [];

        if ($alumnos !== [] && $actividades !== []) {
            $inscIds = array_map(static fn (array $r): int => (int) $r['id_inscripcion'], $alumnos);
            $actIds = array_map(static fn (array $r): int => (int) $r['id_actividad'], $actividades);

            $inInsc = implode(',', array_fill(0, count($inscIds), '?'));
            $inAct = implode(',', array_fill(0, count($actIds), '?'));

            $calRows = $this->db->query(
                "SELECT c.id_inscripcion, c.id_actividad, c.calificacion
                 FROM calificaciones c
                 WHERE c.id_inscripcion IN ({$inInsc})
                   AND c.id_actividad IN ({$inAct})",
                array_merge($inscIds, $actIds)
            )->getResultArray();

            $pondByAct = [];
            foreach ($actividades as $act) {
                $pondByAct[(int) $act['id_actividad']] = (float) $act['ponderacion'];
            }

            $itemsByInsc = [];
            foreach ($calRows as $row) {
                $idInsc = (int) $row['id_inscripcion'];
                $idAct = (int) $row['id_actividad'];
                $cal = (float) $row['calificacion'];
                $calMap["{$idInsc}_{$idAct}"] = $cal;
                $itemsByInsc[$idInsc][] = [
                    'calificacion' => $cal,
                    'ponderacion'  => $pondByAct[$idAct] ?? 0.0,
                ];
            }

            foreach ($inscIds as $idInsc) {
                $promedios[$idInsc] = self::calcularPromedio($itemsByInsc[$idInsc] ?? []);
            }
        } else {
            foreach ($alumnos as $al) {
                $promedios[(int) $al['id_inscripcion']] = ['promedio' => null, 'estado' => 'PENDIENTE'];
            }
        }

        return [
            'alumnos'        => $alumnos,
            'actividades'    => $actividades,
            'calificaciones' => $calMap,
            'promedios'      => $promedios,
        ];
    }

    public function getActividadesIdsValidas(int $idAsignacion, int $idMateria, int $idPeriodo): array
    {
        $rows = $this->db->query(
            "SELECT id_actividad
             FROM actividades
             WHERE id_asignacion = ?
               AND id_materia = ?
               AND id_periodo = ?",
            [$idAsignacion, $idMateria, $idPeriodo]
        )->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id_actividad'], $rows);
    }

    public function getInscripcionesActivasIds(int $idGrupo, int $idCiclo): array
    {
        $rows = $this->db->query(
            "SELECT id_inscripcion
             FROM inscripciones
             WHERE id_grupo = ? AND id_ciclo = ? AND estado = 'ACTIVA'",
            [$idGrupo, $idCiclo]
        )->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id_inscripcion'], $rows);
    }

    public function guardarSabana(array $items): int
    {
        $this->db->transStart();
        try {
            $count = 0;
            foreach ($items as $item) {
                $this->db->query(
                    "INSERT INTO calificaciones (id_inscripcion, id_actividad, calificacion)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                         calificacion = VALUES(calificacion),
                         updated_at = CURRENT_TIMESTAMP",
                    [
                        (int) $item['id_inscripcion'],
                        (int) $item['id_actividad'],
                        round((float) $item['calificacion'], 2),
                    ]
                );
                $count++;
            }
            $this->db->transComplete();
            return $count;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
