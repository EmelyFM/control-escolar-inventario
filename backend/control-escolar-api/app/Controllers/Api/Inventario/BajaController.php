<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioAsignacionModel;
use App\Models\InventarioBajaModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use App\Services\Inventario\InventarioAuditoriaService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Controlador de bajas definitivas de activos sin eliminación física (RN-INV-04, exclusivo ADMIN).
 */
final class BajaController extends BaseApiController
{
    private const ESTADOS_FISICOS = ['NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION'];

    public function index(): ResponseInterface
    {
        $filters = [
            'fecha_inicio' => trim((string) ($this->request->getGet('fecha_inicio') ?? '')),
            'fecha_fin'    => trim((string) ($this->request->getGet('fecha_fin') ?? '')),
        ];

        $items = (new InventarioBajaModel())->getAll($filters);
        return $this->jsonSuccess('Bajas obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idProducto = (int) ($payload['id_producto'] ?? 0);
        $motivo = SchoolValidator::cleanString($payload['motivo_baja'] ?? '');
        $fecha = trim((string) ($payload['fecha_baja'] ?? date('Y-m-d')));
        $estadoFisico = strtoupper(trim((string) ($payload['estado_fisico'] ?? 'DANADO')));
        $observaciones = SchoolValidator::cleanString($payload['observaciones'] ?? '');

        if ($idProducto <= 0 || $motivo === '') {
            return $this->jsonError('El artículo y el motivo de la baja son obligatorios.', 422);
        }
        if (!SchoolValidator::isValidDate($fecha)) {
            return $this->jsonError('La fecha de baja es inválida.', 422);
        }
        if (!in_array($estadoFisico, self::ESTADOS_FISICOS, true)) {
            return $this->jsonError('Estado físico inválido.', 422);
        }

        $productoModel = new InventarioProductoModel();
        $bajaModel = new InventarioBajaModel();
        $producto = $productoModel->findById($idProducto);

        if (!$producto) {
            return $this->jsonError('El artículo especificado no existe.', 404);
        }
        if ($producto['estatus_administrativo'] === 'DADO_DE_BAJA' || $bajaModel->existsForProducto($idProducto)) {
            return $this->jsonError('Este artículo ya fue dado de baja previamente.', 409);
        }

        $idUsuario = (int) $this->currentIdUsuario();
        $db = Database::connect();
        $db->transException(true)->transStart();

        $ahora = date('Y-m-d H:i:s');
        $idBaja = $bajaModel->create([
            'id_producto'     => $idProducto,
            'codigo_producto' => $producto['codigo'],
            'motivo_baja'     => $motivo,
            'fecha_baja'      => $fecha,
            'estado_fisico'   => $estadoFisico,
            'observaciones'   => $observaciones,
            'autorizado_por'  => $idUsuario,
        ]);

        // Conservar registro físico en MySQL cambiando únicamente su estatus (RN-INV-04)
        (new InventarioAsignacionModel())->cerrarActivasDeProducto($idProducto, $ahora);
        $db->table('inventario_productos')->where('id_producto', $idProducto)->update([
            'estado_fisico'          => $estadoFisico,
            'estatus_administrativo' => 'DADO_DE_BAJA',
            'id_responsable'         => null,
        ]);

        (new InventarioMovimientoModel())->create([
            'id_producto'                => $idProducto,
            'codigo_producto'            => $producto['codigo'],
            'tipo_movimiento'            => 'SALIDA',
            'id_ubicacion_anterior'      => (int) $producto['id_ubicacion'],
            'ubicacion_anterior_texto'   => $producto['ubicacion_nombre'],
            'id_ubicacion_nueva'         => (int) $producto['id_ubicacion'],
            'ubicacion_nueva_texto'      => $producto['ubicacion_nombre'],
            'id_responsable_anterior'    => $producto['id_responsable'] ? (int) $producto['id_responsable'] : null,
            'responsable_anterior_texto' => $producto['responsable_nombre'] ?? 'Sin asignar',
            'estatus_anterior'           => $producto['estatus_administrativo'],
            'estatus_nuevo'              => 'DADO_DE_BAJA',
            'fecha_movimiento'           => $ahora,
            'motivo'                     => 'Baja definitiva: ' . $motivo,
            'observaciones'              => $observaciones,
            'realizado_por'              => $idUsuario,
        ]);

        (new InventarioAuditoriaService())->log(
            'inventario_bajas',
            $idBaja,
            'BAJA',
            "Baja definitiva autorizada para {$producto['codigo']}: {$motivo}",
            $idUsuario,
            ['estatus_administrativo' => $producto['estatus_administrativo']],
            ['estatus_administrativo' => 'DADO_DE_BAJA', 'fecha_baja' => $fecha],
            $this->request->getIPAddress()
        );

        $db->transComplete();

        return $this->jsonCreated('Baja registrada correctamente. El historial del artículo ha sido conservado.', ['id_baja' => $idBaja]);
    }
}
