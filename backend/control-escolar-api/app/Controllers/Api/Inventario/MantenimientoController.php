<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioMantenimientoModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use App\Models\InventarioResponsableModel;
use App\Services\Inventario\InventarioAuditoriaService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Controlador de mantenimientos preventivos y correctivos (exclusivo ADMIN).
 */
final class MantenimientoController extends BaseApiController
{
    private const TIPOS   = ['PREVENTIVO', 'CORRECTIVO'];
    private const ESTADOS = ['PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'CANCELADO'];

    private InventarioMantenimientoModel $model;
    private InventarioAuditoriaService $auditoria;

    public function __construct()
    {
        $this->model = new InventarioMantenimientoModel();
        $this->auditoria = new InventarioAuditoriaService();
    }

    public function index(): ResponseInterface
    {
        $filters = [
            'id_producto'          => $this->request->getGet('id_producto'),
            'tipo_mantenimiento'   => strtoupper(trim((string) ($this->request->getGet('tipo_mantenimiento') ?? ''))),
            'estado_mantenimiento' => strtoupper(trim((string) ($this->request->getGet('estado_mantenimiento') ?? ''))),
        ];

        $items = $this->model->getAll($filters);
        return $this->jsonSuccess('Mantenimientos obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $idProducto = (int) ($payload['id_producto'] ?? 0);
        $producto = $idProducto > 0 ? (new InventarioProductoModel())->findById($idProducto) : null;

        if (!$producto) {
            return $this->jsonError('El artículo especificado no existe.', 404);
        }
        if ($producto['estatus_administrativo'] === 'DADO_DE_BAJA') {
            return $this->jsonError('No se puede registrar mantenimiento a un artículo dado de baja.', 409);
        }

        $validated = $this->validatePayload($payload);
        if (isset($validated['error'])) {
            return $this->jsonError($validated['error'], 422);
        }

        $idUsuario = (int) $this->currentIdUsuario();
        $db = Database::connect();
        $db->transException(true)->transStart();

        $id = $this->model->create(array_merge($validated, [
            'id_producto'     => $idProducto,
            'codigo_producto' => $producto['codigo'],
            'registrado_por'  => $idUsuario,
        ]));

        // Actualizar estatus del producto si el mantenimiento está activo
        if (in_array($validated['estado_mantenimiento'], ['PENDIENTE', 'EN_PROCESO'], true)) {
            $db->table('inventario_productos')->where('id_producto', $idProducto)->update([
                'estado_fisico'          => 'EN_REPARACION',
                'estatus_administrativo' => 'EN_REPARACION',
            ]);

            (new InventarioMovimientoModel())->create([
                'id_producto'              => $idProducto,
                'codigo_producto'          => $producto['codigo'],
                'tipo_movimiento'          => 'CAMBIO_ESTATUS',
                'id_ubicacion_anterior'    => (int) $producto['id_ubicacion'],
                'ubicacion_anterior_texto' => $producto['ubicacion_nombre'],
                'id_ubicacion_nueva'       => (int) $producto['id_ubicacion'],
                'ubicacion_nueva_texto'    => $producto['ubicacion_nombre'],
                'estatus_anterior'         => $producto['estatus_administrativo'],
                'estatus_nuevo'            => 'EN_REPARACION',
                'fecha_movimiento'         => date('Y-m-d H:i:s'),
                'motivo'                   => 'Ingreso a mantenimiento ' . $validated['tipo_mantenimiento'],
                'observaciones'            => $validated['descripcion_dano'],
                'realizado_por'            => $idUsuario,
            ]);
        }

        $this->auditoria->log(
            'inventario_mantenimientos',
            $id,
            'MANTENIMIENTO',
            "Mantenimiento {$validated['tipo_mantenimiento']} registrado para {$producto['codigo']}",
            $idUsuario,
            null,
            $validated,
            $this->request->getIPAddress()
        );

        $db->transComplete();

        return $this->jsonCreated('Mantenimiento registrado correctamente.', ['id_mantenimiento' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('El registro de mantenimiento no existe.', 404);
        }

        $validated = $this->validatePayload($this->getPayload());
        if (isset($validated['error'])) {
            return $this->jsonError($validated['error'], 422);
        }

        $idUsuario = (int) $this->currentIdUsuario();
        $db = Database::connect();
        $db->transException(true)->transStart();

        $this->model->update($id, $validated);

        $producto = (new InventarioProductoModel())->findById((int) $actual['id_producto']);
        if ($producto && $producto['estatus_administrativo'] !== 'DADO_DE_BAJA') {
            if ($validated['estado_mantenimiento'] === 'FINALIZADO') {
                $db->table('inventario_productos')->where('id_producto', (int) $actual['id_producto'])->update([
                    'estado_fisico'          => 'BUENO',
                    'estatus_administrativo' => 'ACTIVO',
                ]);
            } elseif (in_array($validated['estado_mantenimiento'], ['PENDIENTE', 'EN_PROCESO'], true)) {
                $db->table('inventario_productos')->where('id_producto', (int) $actual['id_producto'])->update([
                    'estado_fisico'          => 'EN_REPARACION',
                    'estatus_administrativo' => 'EN_REPARACION',
                ]);
            }
        }

        $this->auditoria->log(
            'inventario_mantenimientos',
            $id,
            'UPDATE',
            "Mantenimiento actualizado ({$validated['estado_mantenimiento']}) para {$actual['codigo_producto']}",
            $idUsuario,
            $actual,
            $validated,
            $this->request->getIPAddress()
        );

        $db->transComplete();

        return $this->jsonSuccess('Mantenimiento actualizado correctamente.');
    }

    private function validatePayload(array $payload): array
    {
        $descripcion = SchoolValidator::cleanString($payload['descripcion_dano'] ?? '');
        $fechaReporte = trim((string) ($payload['fecha_reporte'] ?? date('Y-m-d')));
        $idResponsable = !empty($payload['id_responsable']) ? (int) $payload['id_responsable'] : null;
        $tipo = strtoupper(trim((string) ($payload['tipo_mantenimiento'] ?? 'CORRECTIVO')));
        $costo = $payload['costo'] ?? 0;
        $estado = strtoupper(trim((string) ($payload['estado_mantenimiento'] ?? 'PENDIENTE')));
        $fechaFin = trim((string) ($payload['fecha_finalizacion'] ?? ''));

        if ($descripcion === '') {
            return ['error' => 'La descripción del daño o servicio es obligatoria.'];
        }
        if (!SchoolValidator::isValidDate($fechaReporte)) {
            return ['error' => 'La fecha de reporte es inválida.'];
        }
        if ($fechaFin !== '' && !SchoolValidator::isValidDate($fechaFin)) {
            return ['error' => 'La fecha de finalización es inválida.'];
        }
        if (!in_array($tipo, self::TIPOS, true)) {
            return ['error' => 'Tipo de mantenimiento inválido.'];
        }
        if (!in_array($estado, self::ESTADOS, true)) {
            return ['error' => 'Estado de mantenimiento inválido.'];
        }
        if (!is_numeric($costo) || (float) $costo < 0) {
            return ['error' => 'El costo debe ser un valor numérico mayor o igual a 0.'];
        }
        if ($idResponsable !== null && !(new InventarioResponsableModel())->findById($idResponsable)) {
            return ['error' => 'El responsable especificado no existe.'];
        }

        if ($estado === 'FINALIZADO' && $fechaFin === '') {
            $fechaFin = date('Y-m-d');
        }

        return [
            'descripcion_dano'     => $descripcion,
            'fecha_reporte'        => $fechaReporte,
            'id_responsable'       => $idResponsable,
            'tipo_mantenimiento'   => $tipo,
            'costo'                => (float) $costo,
            'estado_mantenimiento' => $estado,
            'fecha_finalizacion'   => $fechaFin,
            'observaciones'        => SchoolValidator::cleanString($payload['observaciones'] ?? ''),
        ];
    }
}
