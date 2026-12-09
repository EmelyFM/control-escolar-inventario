<?php

declare(strict_types=1);

namespace App\Services\Inventario;

use App\Models\InventarioAsignacionModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use App\Models\InventarioResponsableModel;
use Config\Database;

/**
 * Servicio transaccional de asignación de artículos a responsables (RN-INV-07, RN-INV-08, RN-INV-09, RN-INV-13).
 */
final class InventarioAsignacionService
{
    public function asignar(
        int $idProducto,
        int $idResponsable,
        string $motivo,
        string $observaciones,
        int $idUsuario,
        ?string $ip = null
    ): array {
        $productoModel = new InventarioProductoModel();
        $responsableModel = new InventarioResponsableModel();
        $asignacionModel = new InventarioAsignacionModel();
        $movimientoModel = new InventarioMovimientoModel();
        $auditoria = new InventarioAuditoriaService();

        $producto = $productoModel->findById($idProducto);
        if (!$producto) {
            return ['error' => 'El artículo especificado no existe.', 'status' => 404];
        }
        if ($producto['estatus_administrativo'] === 'DADO_DE_BAJA') {
            return ['error' => 'No se puede asignar un artículo que ya fue dado de baja (RN-INV-09).', 'status' => 409];
        }

        $responsable = $responsableModel->findById($idResponsable);
        if (!$responsable) {
            return ['error' => 'El responsable especificado no existe.', 'status' => 404];
        }
        if ($responsable['estado'] !== 'ACTIVO') {
            return ['error' => 'No se permite asignar artículos a un responsable INACTIVO (RN-INV-08).', 'status' => 409];
        }

        $db = Database::connect();
        $db->transException(true)->transStart();

        $ahora = date('Y-m-d H:i:s');
        $asignacionModel->cerrarActivasDeProducto($idProducto, $ahora);
        $idAsignacion = $asignacionModel->create([
            'id_producto'      => $idProducto,
            'id_responsable'   => $idResponsable,
            'fecha_asignacion' => $ahora,
            'motivo'           => $motivo !== '' ? $motivo : 'Asignación de resguardo',
            'observaciones'    => $observaciones,
            'asignado_por'     => $idUsuario,
        ]);

        $db->table('inventario_productos')
            ->where('id_producto', $idProducto)
            ->update(['id_responsable' => $idResponsable]);

        $movimientoModel->create([
            'id_producto'                => $idProducto,
            'codigo_producto'            => $producto['codigo'],
            'tipo_movimiento'            => 'CAMBIO_RESPONSABLE',
            'id_ubicacion_anterior'      => (int) $producto['id_ubicacion'],
            'ubicacion_anterior_texto'   => $producto['ubicacion_nombre'],
            'id_ubicacion_nueva'         => (int) $producto['id_ubicacion'],
            'ubicacion_nueva_texto'      => $producto['ubicacion_nombre'],
            'id_responsable_anterior'    => $producto['id_responsable'] ? (int) $producto['id_responsable'] : null,
            'responsable_anterior_texto' => $producto['responsable_nombre'] ?? 'Sin asignar',
            'id_responsable_nuevo'       => $idResponsable,
            'responsable_nuevo_texto'    => $responsable['nombre_completo'],
            'fecha_movimiento'           => $ahora,
            'motivo'                     => $motivo !== '' ? $motivo : 'Asignación de resguardo',
            'observaciones'              => $observaciones,
            'realizado_por'              => $idUsuario,
        ]);

        $auditoria->log(
            'inventario_asignaciones',
            $idAsignacion,
            'ASIGNACION',
            "Artículo {$producto['codigo']} asignado a {$responsable['nombre_completo']}",
            $idUsuario,
            ['id_responsable' => $producto['id_responsable']],
            ['id_responsable' => $idResponsable, 'motivo' => $motivo],
            $ip
        );

        $db->transComplete();

        return ['id_asignacion' => $idAsignacion];
    }
}
