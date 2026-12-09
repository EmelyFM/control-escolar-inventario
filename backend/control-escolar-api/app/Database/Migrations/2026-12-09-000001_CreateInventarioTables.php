<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migración del módulo de Inventario y Control de Activos Escolares (exclusivo ADMIN).
 */
class CreateInventarioTables extends Migration
{
    public function up(): void
    {
        // 1. Categorías de inventario
        $this->forge->addField([
            'id_categoria' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nombre'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'descripcion'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'activo'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_categoria', true);
        $this->forge->addUniqueKey('nombre', 'uq_inv_categorias_nombre');
        $this->forge->createTable('inventario_categorias', true, ['ENGINE' => 'InnoDB']);

        // 2. Ubicaciones físicas de la escuela
        $this->forge->addField([
            'id_ubicacion' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'edificio'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'piso'         => ['type' => 'VARCHAR', 'constraint' => 60],
            'area'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'numero_aula'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'laboratorio'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'oficina'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'almacen'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'descripcion'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'activo'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'   => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_ubicacion', true);
        $this->forge->addKey(['edificio', 'area'], false, false, 'idx_inv_ubicaciones_edificio_area');
        $this->forge->createTable('inventario_ubicaciones', true, ['ENGINE' => 'InnoDB']);

        // 3. Responsables de bienes (personal sin acceso al módulo)
        $this->forge->addField([
            'id_responsable'  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nombre_completo' => ['type' => 'VARCHAR', 'constraint' => 150],
            'departamento'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'cargo'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'correo'          => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'telefono'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'estado'          => ['type' => 'ENUM', 'constraint' => ['ACTIVO', 'INACTIVO'], 'default' => 'ACTIVO'],
            'created_at'      => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'      => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_responsable', true);
        $this->forge->addUniqueKey('correo', 'uq_inv_responsables_correo');
        $this->forge->addKey('estado', false, false, 'idx_inv_responsables_estado');
        $this->forge->createTable('inventario_responsables', true, ['ENGINE' => 'InnoDB']);

        // 4. Productos / Activos individuales
        $this->forge->addField([
            'id_producto'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'codigo'                 => ['type' => 'VARCHAR', 'constraint' => 20],
            'nombre'                 => ['type' => 'VARCHAR', 'constraint' => 150],
            'id_categoria'           => ['type' => 'INT', 'unsigned' => true],
            'descripcion'            => ['type' => 'TEXT', 'null' => true],
            'marca'                  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'modelo'                 => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'numero_serie'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'fecha_adquisicion'      => ['type' => 'DATE', 'null' => true],
            'costo_adquisicion'      => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'estado_fisico'          => ['type' => 'ENUM', 'constraint' => ['NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION'], 'default' => 'BUENO'],
            'estatus_administrativo' => ['type' => 'ENUM', 'constraint' => ['ACTIVO', 'INACTIVO', 'EN_REPARACION', 'DADO_DE_BAJA', 'EXTRAVIADO'], 'default' => 'ACTIVO'],
            'id_ubicacion'           => ['type' => 'INT', 'unsigned' => true],
            'id_responsable'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'fotografia'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'observaciones'          => ['type' => 'TEXT', 'null' => true],
            'fecha_registro'         => ['type' => 'DATETIME', 'null' => false],
            'registrado_por'         => ['type' => 'INT', 'unsigned' => true],
            'created_at'             => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'             => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_producto', true);
        $this->forge->addUniqueKey('codigo', 'uq_inv_productos_codigo');
        $this->forge->addKey('estatus_administrativo', false, false, 'idx_inv_productos_estatus');
        $this->forge->addKey('estado_fisico', false, false, 'idx_inv_productos_estado_fisico');
        $this->forge->addForeignKey('id_categoria', 'inventario_categorias', 'id_categoria', 'CASCADE', 'RESTRICT', 'fk_inv_prod_categoria');
        $this->forge->addForeignKey('id_ubicacion', 'inventario_ubicaciones', 'id_ubicacion', 'CASCADE', 'RESTRICT', 'fk_inv_prod_ubicacion');
        $this->forge->addForeignKey('id_responsable', 'inventario_responsables', 'id_responsable', 'CASCADE', 'RESTRICT', 'fk_inv_prod_responsable');
        $this->forge->addForeignKey('registrado_por', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_prod_usuario');
        $this->forge->createTable('inventario_productos', true, ['ENGINE' => 'InnoDB']);

        // 5. Asignaciones históricas de responsables
        $this->forge->addField([
            'id_asignacion'    => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_producto'      => ['type' => 'INT', 'unsigned' => true],
            'id_responsable'   => ['type' => 'INT', 'unsigned' => true],
            'fecha_asignacion' => ['type' => 'DATETIME', 'null' => false],
            'fecha_fin'        => ['type' => 'DATETIME', 'null' => true],
            'activa'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'motivo'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'observaciones'    => ['type' => 'TEXT', 'null' => true],
            'asignado_por'     => ['type' => 'INT', 'unsigned' => true],
            'created_at'       => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_asignacion', true);
        $this->forge->addKey(['id_producto', 'activa'], false, false, 'idx_inv_asig_producto_activa');
        $this->forge->addForeignKey('id_producto', 'inventario_productos', 'id_producto', 'CASCADE', 'RESTRICT', 'fk_inv_asig_producto');
        $this->forge->addForeignKey('id_responsable', 'inventario_responsables', 'id_responsable', 'CASCADE', 'RESTRICT', 'fk_inv_asig_responsable');
        $this->forge->addForeignKey('asignado_por', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_asig_usuario');
        $this->forge->createTable('inventario_asignaciones', true, ['ENGINE' => 'InnoDB']);

        // 6. Movimientos históricos inmutables
        $this->forge->addField([
            'id_movimiento'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_producto'                => ['type' => 'INT', 'unsigned' => true],
            'codigo_producto'            => ['type' => 'VARCHAR', 'constraint' => 20],
            'tipo_movimiento'            => ['type' => 'ENUM', 'constraint' => ['ENTRADA', 'SALIDA', 'CAMBIO_UBICACION', 'CAMBIO_RESPONSABLE', 'DEVOLUCION', 'TRANSFERENCIA', 'CAMBIO_ESTATUS']],
            'id_ubicacion_anterior'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ubicacion_anterior_texto'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'id_ubicacion_nueva'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'ubicacion_nueva_texto'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'id_responsable_anterior'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'responsable_anterior_texto' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'id_responsable_nuevo'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'responsable_nuevo_texto'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'estatus_anterior'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'estatus_nuevo'              => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'fecha_movimiento'           => ['type' => 'DATETIME', 'null' => false],
            'motivo'                     => ['type' => 'VARCHAR', 'constraint' => 255],
            'observaciones'              => ['type' => 'TEXT', 'null' => true],
            'realizado_por'              => ['type' => 'INT', 'unsigned' => true],
            'created_at'                 => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_movimiento', true);
        $this->forge->addKey(['id_producto', 'fecha_movimiento'], false, false, 'idx_inv_mov_producto_fecha');
        $this->forge->addKey('tipo_movimiento', false, false, 'idx_inv_mov_tipo');
        $this->forge->addForeignKey('id_producto', 'inventario_productos', 'id_producto', 'CASCADE', 'RESTRICT', 'fk_inv_mov_producto');
        $this->forge->addForeignKey('id_ubicacion_anterior', 'inventario_ubicaciones', 'id_ubicacion', 'CASCADE', 'SET NULL', 'fk_inv_mov_ubic_ant');
        $this->forge->addForeignKey('id_ubicacion_nueva', 'inventario_ubicaciones', 'id_ubicacion', 'CASCADE', 'SET NULL', 'fk_inv_mov_ubic_nva');
        $this->forge->addForeignKey('id_responsable_anterior', 'inventario_responsables', 'id_responsable', 'CASCADE', 'SET NULL', 'fk_inv_mov_resp_ant');
        $this->forge->addForeignKey('id_responsable_nuevo', 'inventario_responsables', 'id_responsable', 'CASCADE', 'SET NULL', 'fk_inv_mov_resp_nvo');
        $this->forge->addForeignKey('realizado_por', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_mov_usuario');
        $this->forge->createTable('inventario_movimientos', true, ['ENGINE' => 'InnoDB']);

        // 7. Mantenimientos preventivos y correctivos
        $this->forge->addField([
            'id_mantenimiento'     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_producto'          => ['type' => 'INT', 'unsigned' => true],
            'codigo_producto'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'descripcion_dano'     => ['type' => 'TEXT'],
            'fecha_reporte'        => ['type' => 'DATE'],
            'id_responsable'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'tipo_mantenimiento'   => ['type' => 'ENUM', 'constraint' => ['PREVENTIVO', 'CORRECTIVO']],
            'costo'                => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'estado_mantenimiento' => ['type' => 'ENUM', 'constraint' => ['PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'CANCELADO'], 'default' => 'PENDIENTE'],
            'fecha_finalizacion'   => ['type' => 'DATE', 'null' => true],
            'observaciones'        => ['type' => 'TEXT', 'null' => true],
            'registrado_por'       => ['type' => 'INT', 'unsigned' => true],
            'created_at'           => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at'           => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_mantenimiento', true);
        $this->forge->addKey(['id_producto', 'estado_mantenimiento'], false, false, 'idx_inv_mant_producto_estado');
        $this->forge->addForeignKey('id_producto', 'inventario_productos', 'id_producto', 'CASCADE', 'RESTRICT', 'fk_inv_mant_producto');
        $this->forge->addForeignKey('id_responsable', 'inventario_responsables', 'id_responsable', 'CASCADE', 'SET NULL', 'fk_inv_mant_responsable');
        $this->forge->addForeignKey('registrado_por', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_mant_usuario');
        $this->forge->createTable('inventario_mantenimientos', true, ['ENGINE' => 'InnoDB']);

        // 8. Bajas de artículos (sin eliminación física)
        $this->forge->addField([
            'id_baja'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_producto'     => ['type' => 'INT', 'unsigned' => true],
            'codigo_producto' => ['type' => 'VARCHAR', 'constraint' => 20],
            'motivo_baja'     => ['type' => 'TEXT'],
            'fecha_baja'      => ['type' => 'DATE'],
            'estado_fisico'   => ['type' => 'ENUM', 'constraint' => ['NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION']],
            'observaciones'   => ['type' => 'TEXT', 'null' => true],
            'autorizado_por'  => ['type' => 'INT', 'unsigned' => true],
            'created_at'      => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id_baja', true);
        $this->forge->addUniqueKey('id_producto', 'uq_inv_bajas_producto');
        $this->forge->addKey('fecha_baja', false, false, 'idx_inv_bajas_fecha');
        $this->forge->addForeignKey('id_producto', 'inventario_productos', 'id_producto', 'CASCADE', 'RESTRICT', 'fk_inv_baja_producto');
        $this->forge->addForeignKey('autorizado_por', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_baja_usuario');
        $this->forge->createTable('inventario_bajas', true, ['ENGINE' => 'InnoDB']);

        // 9. Auditoría del módulo de inventario
        $this->forge->addField([
            'id_auditoria'     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'tabla_afectada'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'id_registro'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'accion'           => ['type' => 'VARCHAR', 'constraint' => 40],
            'descripcion'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'datos_anteriores' => ['type' => 'LONGTEXT', 'null' => true],
            'datos_nuevos'     => ['type' => 'LONGTEXT', 'null' => true],
            'id_usuario'       => ['type' => 'INT', 'unsigned' => true],
            'ip_address'       => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => false],
        ]);
        $this->forge->addKey('id_auditoria', true);
        $this->forge->addKey(['tabla_afectada', 'accion'], false, false, 'idx_inv_auditoria_tabla_accion');
        $this->forge->addKey('created_at', false, false, 'idx_inv_auditoria_fecha');
        $this->forge->addForeignKey('id_usuario', 'usuarios', 'id_usuario', 'CASCADE', 'RESTRICT', 'fk_inv_aud_usuario');
        $this->forge->createTable('inventario_auditoria', true, ['ENGINE' => 'InnoDB']);

        // Semilla inicial de categorías institucionales
        $categorias = [
            ['nombre' => 'Mobiliario', 'descripcion' => 'Mesas, sillas, escritorios, archiveros y estantes'],
            ['nombre' => 'Equipo de cómputo', 'descripcion' => 'Laptops, computadoras de escritorio, monitores e impresoras'],
            ['nombre' => 'Equipo electrónico', 'descripcion' => 'Proyectores, pantallas, equipo de audio y video'],
            ['nombre' => 'Material didáctico', 'descripcion' => 'Material de apoyo pedagógico y enseñanza'],
            ['nombre' => 'Material institucional', 'descripcion' => 'Lonas, banderas, escudos y señalética escolar'],
            ['nombre' => 'Equipo de laboratorio', 'descripcion' => 'Microscopios, cristalería e instrumentos de ciencias'],
            ['nombre' => 'Herramientas', 'descripcion' => 'Herramientas manuales, eléctricas y de mantenimiento'],
            ['nombre' => 'Equipo deportivo', 'descripcion' => 'Balones, redes, colchonetas y material de educación física'],
            ['nombre' => 'Otros', 'descripcion' => 'Otros bienes y activos escolares'],
        ];

        $builder = $this->db->table('inventario_categorias');
        foreach ($categorias as $cat) {
            if ($builder->where('nombre', $cat['nombre'])->countAllResults() === 0) {
                $builder->insert($cat);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('inventario_auditoria', true);
        $this->forge->dropTable('inventario_bajas', true);
        $this->forge->dropTable('inventario_mantenimientos', true);
        $this->forge->dropTable('inventario_movimientos', true);
        $this->forge->dropTable('inventario_asignaciones', true);
        $this->forge->dropTable('inventario_productos', true);
        $this->forge->dropTable('inventario_responsables', true);
        $this->forge->dropTable('inventario_ubicaciones', true);
        $this->forge->dropTable('inventario_categorias', true);
    }
}
