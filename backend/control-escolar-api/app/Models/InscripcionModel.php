<?php

declare(strict_types=1);

namespace App\Models;

use Throwable;

/**
 * Modelo de acceso a datos para inscripciones de alumnos a grupos y ciclos (RN-04).
 */
final class InscripcionModel extends BaseSchoolModel
{
    public function getAll(?int $idCiclo = null, ?int $idGrupo = null, ?int $idGrado = null): array
    {
        $sql = "SELECT
                    i.id_inscripcion,
                    i.id_alumno,
                    i.id_grupo,
                    i.id_ciclo,
                    i.fecha_inscripcion,
                    i.estado,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    g.nombre AS grupo_nombre,
                    gr.id_grado,
                    gr.numero_grado,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                WHERE 1=1";
        $params = [];

        if ($idCiclo !== null) {
            $sql .= " AND i.id_ciclo = ?";
            $params[] = $idCiclo;
        }
        if ($idGrupo !== null) {
            $sql .= " AND i.id_grupo = ?";
            $params[] = $idGrupo;
        }
        if ($idGrado !== null) {
            $sql .= " AND gr.id_grado = ?";
            $params[] = $idGrado;
        }
        $sql .= " ORDER BY c.fecha_inicio DESC, gr.numero_grado ASC, g.nombre ASC, a.apellido_paterno ASC, a.apellido_materno ASC";

        return $this->db->query($sql, $params)->getResultArray();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT
                    i.*,
                    a.curp,
                    CONCAT_WS(' ', a.nombre, a.apellido_paterno, a.apellido_materno) AS alumno_nombre,
                    g.id_grado,
                    g.nombre AS grupo_nombre,
                    gr.nombre AS grado_nombre,
                    c.nombre AS ciclo_nombre
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                INNER JOIN ciclos_escolares c ON c.id_ciclo = i.id_ciclo
                WHERE i.id_inscripcion = ?
                LIMIT 1";
        return $this->db->query($sql, [$id])->getRowArray() ?: null;
    }

    public function alumnoInscritoEnCiclo(int $idAlumno, int $idCiclo, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 AS found FROM inscripciones WHERE id_alumno = ? AND id_ciclo = ?";
        $params = [$idAlumno, $idCiclo];

        if ($excludeId !== null) {
            $sql .= " AND id_inscripcion <> ?";
            $params[] = $excludeId;
        }
        $sql .= " LIMIT 1";

        return (bool) $this->db->query($sql, $params)->getRowArray();
    }

    public function create(
        int $idAlumno,
        int $idGrupo,
        int $idCiclo,
        string $fechaInscripcion,
        string $estado = 'ACTIVA'
    ): int {
        $this->db->query(
            "INSERT INTO inscripciones (id_alumno, id_grupo, id_ciclo, fecha_inscripcion, estado)
             VALUES (?, ?, ?, ?, ?)",
            [$idAlumno, $idGrupo, $idCiclo, $fechaInscripcion, $estado]
        );
        return (int) $this->db->insertID();
    }

    public function update(int $id, int $idGrupo, string $fechaInscripcion, string $estado): bool
    {
        return (bool) $this->db->query(
            "UPDATE inscripciones
             SET id_grupo = ?, fecha_inscripcion = ?, estado = ?
             WHERE id_inscripcion = ?",
            [$idGrupo, $fechaInscripcion, $estado, $id]
        );
    }

    public function hasDependencies(int $id): bool
    {
        $row = $this->db->query(
            "SELECT (
                (SELECT COUNT(*) FROM asistencias WHERE id_inscripcion = ?) +
                (SELECT COUNT(*) FROM calificaciones WHERE id_inscripcion = ?)
            ) AS total",
            [$id, $id]
        )->getRowArray();

        return ((int) ($row['total'] ?? 0)) > 0;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->db->query("DELETE FROM inscripciones WHERE id_inscripcion = ?", [$id]);
    }

    /**
     * @param int[] $idsAlumnos
     * @return array{insertados: int, omitidos: int}
     */
    public function createMasivo(
        array $idsAlumnos,
        int $idGrupo,
        int $idCiclo,
        string $fechaInscripcion,
        string $estado = 'ACTIVA'
    ): array {
        $insertados = 0;
        $omitidos = 0;

        $this->db->transStart();
        try {
            foreach ($idsAlumnos as $idAlumno) {
                $exists = $this->db->query(
                    "SELECT 1 AS found FROM inscripciones WHERE id_alumno = ? AND id_ciclo = ? LIMIT 1",
                    [$idAlumno, $idCiclo]
                )->getRowArray();

                if ($exists) {
                    $omitidos++;
                    continue;
                }

                $this->db->query(
                    "INSERT INTO inscripciones (id_alumno, id_grupo, id_ciclo, fecha_inscripcion, estado)
                     VALUES (?, ?, ?, ?, ?)",
                    [$idAlumno, $idGrupo, $idCiclo, $fechaInscripcion, $estado]
                );
                $insertados++;
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return [
            'insertados' => $insertados,
            'omitidos'   => $omitidos,
        ];
    }

    /**
     * Promueve alumnos seleccionados hacia un ciclo/grupo destino, actualizando grupo si ya están en el ciclo destino.
     *
     * @param int[] $idsAlumnos
     * @return array{insertados: int, actualizados: int, omitidos: int}
     */
    public function promoverMasivo(
        array $idsAlumnos,
        int $idGrupoDestino,
        int $idCicloDestino,
        string $fechaInscripcion,
        bool $actualizarSiExiste = true
    ): array {
        $insertados = 0;
        $actualizados = 0;
        $omitidos = 0;

        $this->db->transStart();
        try {
            foreach ($idsAlumnos as $idAlumno) {
                $row = $this->db->query(
                    "SELECT id_inscripcion FROM inscripciones WHERE id_alumno = ? AND id_ciclo = ? LIMIT 1",
                    [$idAlumno, $idCicloDestino]
                )->getRowArray();

                if ($row) {
                    if ($actualizarSiExiste) {
                        $this->db->query(
                            "UPDATE inscripciones SET id_grupo = ?, fecha_inscripcion = ?, estado = 'ACTIVA' WHERE id_inscripcion = ?",
                            [$idGrupoDestino, $fechaInscripcion, (int) $row['id_inscripcion']]
                        );
                        $actualizados++;
                    } else {
                        $omitidos++;
                    }
                    continue;
                }

                $this->db->query(
                    "INSERT INTO inscripciones (id_alumno, id_grupo, id_ciclo, fecha_inscripcion, estado)
                     VALUES (?, ?, ?, ?, 'ACTIVA')",
                    [$idAlumno, $idGrupoDestino, $idCicloDestino, $fechaInscripcion]
                );
                $insertados++;
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return [
            'insertados'   => $insertados,
            'actualizados' => $actualizados,
            'omitidos'     => $omitidos,
        ];
    }

    public function getCandidatosPromocion(int $idCicloOrigen, int $idGrupoOrigen, int $idCicloDestino): array
    {
        $sql = "SELECT
                    a.id_alumno,
                    a.curp,
                    CONCAT_WS(' ', a.apellido_paterno, a.apellido_materno, a.nombre) AS alumno_nombre,
                    i.id_inscripcion AS id_inscripcion_origen,
                    gr.numero_grado,
                    gr.nombre AS grado_origen,
                    g.nombre AS grupo_origen,
                    (
                        SELECT ROUND(AVG(cal.calificacion), 1)
                        FROM calificaciones cal
                        WHERE cal.id_inscripcion = i.id_inscripcion
                    ) AS promedio_referencia
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN grupos g ON g.id_grupo = i.id_grupo
                INNER JOIN grados gr ON gr.id_grado = g.id_grado
                LEFT JOIN inscripciones idest
                    ON idest.id_alumno = a.id_alumno AND idest.id_ciclo = ?
                WHERE i.id_ciclo = ?
                  AND i.id_grupo = ?
                  AND i.estado = 'ACTIVA'
                  AND a.activo = 1
                  AND idest.id_inscripcion IS NULL
                ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        return $this->db->query($sql, [$idCicloDestino, $idCicloOrigen, $idGrupoOrigen])->getResultArray();
    }

    public function countYaInscritosDeGrupoOrigen(int $idCicloOrigen, int $idGrupoOrigen, int $idCicloDestino): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM inscripciones i
                INNER JOIN alumnos a ON a.id_alumno = i.id_alumno
                INNER JOIN inscripciones idest
                    ON idest.id_alumno = a.id_alumno AND idest.id_ciclo = ?
                WHERE i.id_ciclo = ?
                  AND i.id_grupo = ?
                  AND i.estado = 'ACTIVA'
                  AND a.activo = 1";

        $row = $this->db->query($sql, [$idCicloDestino, $idCicloOrigen, $idGrupoOrigen])->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param int[] $idsAlumnos
     */
    public function egresarAlumnosMasivo(array $idsAlumnos, int $idCicloActivo): int
    {
        $egresados = 0;

        $this->db->transStart();
        try {
            foreach ($idsAlumnos as $idAlumno) {
                $exists = $this->db->query(
                    "SELECT 1 AS found FROM inscripciones WHERE id_alumno = ? AND id_ciclo = ? AND estado = 'ACTIVA' LIMIT 1",
                    [$idAlumno, $idCicloActivo]
                )->getRowArray();

                if ($exists) {
                    continue;
                }

                $this->db->query(
                    "UPDATE alumnos SET activo = 0 WHERE id_alumno = ? AND activo = 1",
                    [$idAlumno]
                );
                if ($this->db->affectedRows() > 0) {
                    $egresados++;
                }
            }

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $egresados;
    }
}
