<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de acceso a datos para sábana de calificaciones y cálculo de promedios.
 */
final class CalificacionModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Calcula el promedio ponderado (o simple si ponderaciones = 0) y estado aprobatorio.
     *
     * @param array<int, array{calificacion: float|string, ponderacion: float|string}> $items
     * @return array{promedio: ?float, estado: string}
     */
    public static function calcularPromedio(array $items): array
    {
        if ($items === []) {
            return ['promedio' => null, 'estado' => 'PENDIENTE'];
        }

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
            'estado'   => $promedio >= MIN_PASSING_GRADE ? 'APROBADO' : 'REPROBADO',
        ];
    }

    /**
     * Construye la sábana de calificaciones (alumnos x actividades) y calcula promedios.
     */
    public function getSabana(int $idGrupo, int $idCiclo, int $idMateria, int $idPeriodo): array
    {
        $stmtAl = $this->db->prepare(
            "SELECT
                i.id_inscripcion,
                a.id_alumno,
                a.curp,
                CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre
             FROM inscripciones i
             INNER JOIN alumnos a ON a.id_alumno = i.id_alumno AND a.activo = 1
             WHERE i.id_grupo = :id_grupo
               AND i.id_ciclo = :id_ciclo
               AND i.estado = 'ACTIVA'
             ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC"
        );
        $stmtAl->execute([':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo]);
        $alumnos = $stmtAl->fetchAll();

        $stmtAct = $this->db->prepare(
            "SELECT
                act.id_actividad,
                act.tipo,
                act.titulo,
                act.ponderacion,
                act.fecha_entrega
             FROM actividades act
             INNER JOIN asignaciones_docentes ad ON ad.id_asignacion = act.id_asignacion
             WHERE ad.id_grupo = :id_grupo
               AND ad.id_ciclo = :id_ciclo
               AND act.id_materia = :id_materia
               AND act.id_periodo = :id_periodo
             ORDER BY act.fecha_entrega ASC, act.id_actividad ASC"
        );
        $stmtAct->execute([
            ':id_grupo'   => $idGrupo,
            ':id_ciclo'   => $idCiclo,
            ':id_materia' => $idMateria,
            ':id_periodo' => $idPeriodo,
        ]);
        $actividades = $stmtAct->fetchAll();

        $calMap = [];
        $promedios = [];

        if ($alumnos !== [] && $actividades !== []) {
            $inscIds = array_map(static fn (array $r): int => (int) $r['id_inscripcion'], $alumnos);
            $actIds = array_map(static fn (array $r): int => (int) $r['id_actividad'], $actividades);

            $inInsc = implode(',', array_fill(0, count($inscIds), '?'));
            $inAct = implode(',', array_fill(0, count($actIds), '?'));

            $stmtCal = $this->db->prepare(
                "SELECT c.id_inscripcion, c.id_actividad, c.calificacion
                 FROM calificaciones c
                 WHERE c.id_inscripcion IN ({$inInsc})
                   AND c.id_actividad IN ({$inAct})"
            );
            $stmtCal->execute(array_merge($inscIds, $actIds));

            $pondByAct = [];
            foreach ($actividades as $act) {
                $pondByAct[(int) $act['id_actividad']] = (float) $act['ponderacion'];
            }

            $itemsByInsc = [];
            foreach ($stmtCal->fetchAll() as $row) {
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
        $stmt = $this->db->prepare(
            "SELECT id_actividad
             FROM actividades
             WHERE id_asignacion = :id_asignacion
               AND id_materia = :id_materia
               AND id_periodo = :id_periodo"
        );
        $stmt->execute([
            ':id_asignacion' => $idAsignacion,
            ':id_materia'    => $idMateria,
            ':id_periodo'    => $idPeriodo,
        ]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getInscripcionesActivasIds(int $idGrupo, int $idCiclo): array
    {
        $stmt = $this->db->prepare(
            "SELECT id_inscripcion
             FROM inscripciones
             WHERE id_grupo = :id_grupo AND id_ciclo = :id_ciclo AND estado = 'ACTIVA'"
        );
        $stmt->execute([':id_grupo' => $idGrupo, ':id_ciclo' => $idCiclo]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Inserta o actualiza en lote las calificaciones de la sábana dentro de una transacción.
     */
    public function guardarSabana(array $items): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO calificaciones (id_inscripcion, id_actividad, calificacion)
                 VALUES (:id_inscripcion, :id_actividad, :calificacion)
                 ON DUPLICATE KEY UPDATE
                     calificacion = VALUES(calificacion),
                     updated_at = CURRENT_TIMESTAMP"
            );

            $count = 0;
            foreach ($items as $item) {
                $stmt->execute([
                    ':id_inscripcion' => (int) $item['id_inscripcion'],
                    ':id_actividad'   => (int) $item['id_actividad'],
                    ':calificacion'   => round((float) $item['calificacion'], 2),
                ]);
                $count++;
            }

            $this->db->commit();
            return $count;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
