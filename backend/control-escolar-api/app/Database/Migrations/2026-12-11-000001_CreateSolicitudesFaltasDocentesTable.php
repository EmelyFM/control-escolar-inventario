<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migración para el apartado de solicitud de faltas de docentes.
 */
class CreateSolicitudesFaltasDocentesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id_solicitud'       => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_docente'         => ['type' => 'INT', 'unsigned' => true],
            'fecha_falta'        => ['type' => 'DATE'],
            'anio'               => ['type' => 'SMALLINT', 'unsigned' => true],
            'motivo'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'estado'             => ['type' => 'ENUM', 'constraint' => ['PENDIENTE', 'ACEPTADA', 'RECHAZADA'], 'default' => 'PENDIENTE'],
            'mensaje_respuesta'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'confirmado_por'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'fecha_confirmacion' => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'         => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_solicitud', true);
        $this->forge->addKey(['id_docente', 'fecha_falta'], false, false, 'idx_sol_falta_doc_fecha');
        $this->forge->addKey(['estado', 'anio'], false, false, 'idx_sol_falta_estado_anio');
        $this->forge->addForeignKey('id_docente', 'docentes', 'id_docente', 'CASCADE', 'CASCADE', 'fk_sol_falta_docente');
        $this->forge->addForeignKey('confirmado_por', 'usuarios', 'id_usuario', 'CASCADE', 'SET NULL', 'fk_sol_falta_usuario');
        $this->forge->createTable('solicitudes_faltas_docentes', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('solicitudes_faltas_docentes', true);
    }
}
