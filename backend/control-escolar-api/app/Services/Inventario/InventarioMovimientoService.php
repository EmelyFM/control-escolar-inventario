<?php

declare(strict_types=1);

namespace App\Services\Inventario;

use App\Models\InventarioAsignacionModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use App\Models\InventarioResponsableModel;
use App\Models\InventarioUbicacionModel;
use Config\Database;

/**
 * Servicio transaccional de movimientos históricos de inventario (RN-INV-05, RN-INV-06, RN-INV-09, RN-INV-13).
 */
final class InventarioMovimientoService
{
    public function registrar(array $payload, int $idUsuario, ?string $ip = null): array
    {
        $productoModel = new InventarioProductoModel();
        $ubicacionModel = new InventarioUbicacionModel();
        $responsableModel = new InventarioResponsableModel();
        $movimientoModel = new InventarioMovimientoModel();
        $asignacionModel = new InventarioAsignacionModel();
        $auditoria = new InventarioAuditoriaService();

        $idProducto = (int) ($payload['id_producto'] ?? 0);
        $tipo = strtoupper(trim((string) ($payload['tipo_movimiento'] ?? '')));
        $motivo = trim((string) ($payload['motivo'] ?? ''));
        $observaciones = trim((string) ($payload['observaciones'] ?? ''));

        $tiposValidos = ['ENTRADA', 'SALIDA', 'CAMBIO_UBICACION', 'CAMBIO_RESPONSABLE', 'DEVOLUCION', 'TRANSFERENCIA'];
        if (!in_array($tipo, $tiposValidos, true)) {
            return ['error' => 'Tipo de movimiento inválido.', 'status' => 422];
        }
        if ($motivo === '') {
            return ['error' => 'El motivo del movimiento es obligatorio.', 'status' => 422];
        }

        $producto = $productoModel->findById($idProducto);
        if (!$producto) {
            return ['error' => 'El artículo especificado no existe.', 'status' => 404];
        }
        if ($producto['estatus_administrativo'] === 'DADO_DE_BAJA') {
            return ['error' => 'No se permiten movimientos sobre artículos dados de baja (RN-INV-09).', 'status' => 409];
        }

        $idUbicacionNueva = !empty($payload['id_ubicacion_nueva'])
            ? (int) $payload['id_ubicacion_nueva']
            : (int) $producto['id_ubicacion'];
        $ubicacionNueva = $ubicacionModel->findById($idUbicacionNueva);
        if (!$ubicacionNueva || (int) $ubicacionNueva['activo'] !== 1) {
            return ['error' => 'La ubicación destino no existe o está inactiva.', 'status' => 422];
        }

        $idResponsableNuevo = array_key_exists('id_responsable_nuevo', $payload) && $payload['id_responsable_nuevo'] !== '' && $payload['id_responsable_nuevo'] !== null
            ? (int) $payload['id_responsable_nuevo']
            : ($producto['id_responsable'] ? (int) $producto['id_responsable'] : null);

        $responsableNuevoNombre = 'Sin asignar';
        if ($idResponsableNuevo !== null) {
            $resp = $responsableModel->findById($idResponsableNuevo);
            if (!$resp) {
                return ['error' => 'El responsable destino no existe.', 'status' => 422];
            }
            if ($resp['estado'] !== 'ACTIVO') {
                return ['error' => 'No se permite asignar movimientos a un responsable INACTIVO (RN-INV-08).', 'status' => 409];
            }
            $responsableNuevoNombre = $resp['nombre_completo'];
        }

        if ($tipo === 'CAMBIO_UBICACION' && $idUbicacionNueva === (int) $producto['id_ubicacion']) {
            return ['error' => 'Selecciona una ubicación diferente a la actual.', 'status' => 422];
        }

        $db = Database::connect();
        $db->transException(true)->transStart();

        $ahora = date('Y-m-d H:i:s');
        $idMovimiento = $movimientoModel->create([
            'id_producto'                => $idProducto,
            'codigo_producto'            => $producto['codigo'],
            'tipo_movimiento'            => $tipo,
            'id_ubicacion_anterior'      => (int) $producto['id_ubicacion'],
            'ubicacion_anterior_texto'   => $producto['ubicacion_nombre'],
            'id_ubicacion_nueva'         => $idUbicacionNueva,
            'ubicacion_nueva_texto'      => $ubicacionNueva['etiqueta_completa'],
            'id_responsable_anterior'    => $producto['id_responsable'] ? (int) $producto['id_responsable'] : null,
            'responsable_anterior_texto' => $producto['responsable_nombre'] ?? 'Sin asignar',
            'id_responsable_nuevo'       => $idResponsableNuevo,
            'responsable_nuevo_texto'    => $responsableNuevoNombre,
            'fecha_movimiento'           => $ahora,
            'motivo'                     => $motivo,
            'observaciones'              => $observaciones,
            'realizado_por'              => $idUsuario,
        ]);

        // Actualizar ubicación/responsable actual del producto sin alterar movimientos históricos
        $prodUpdate = ['id_ubicacion' => $idUbicacionNueva];
        if ($idResponsableNuevo !== ($producto['id_responsable'] ? (int) $producto['id_responsable'] : null)) {
            $prodUpdate['id_responsable'] = $idResponsableNuevo;
            $asignacionModel->cerrarActivasDeProducto($idProducto, $ahora);
            if ($idResponsableNuevo !== null) {
                $asignacionModel->create([
                    'id_producto'      => $idProducto,
                    'id_responsable'   => $idResponsableNuevo,
                    'fecha_asignacion' => $ahora,
                    'motivo'           => $motivo,
                    'observaciones'    => $observaciones,
                    'asignado_por'     => $idUsuario,
                ]);
            }
        }
        $db->table('inventario_productos')->where('id_producto', $idProducto)->update($prodUpdate);

        $auditoria->log(
            'inventario_movimientos',
            $idMovimiento,
            'MOVIMIENTO',
            "Movimiento {$tipo} para {$producto['codigo']}: {$motivo}",
            $idUsuario,
            [
                'id_ubicacion'   => $producto['id_ubicacion'],
                'id_responsable' => $producto['id_responsable'],
            ],
            [
                'id_ubicacion'   => $idUbicacionNueva,
                'id_responsable' => $idResponsableNuevo,
                'tipo'           => $tipo,
            ],
            $ip
        );

        $db->transComplete();

        return ['id_movimiento' => $idMovimiento];
    }
}
