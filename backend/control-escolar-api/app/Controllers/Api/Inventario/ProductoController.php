<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Libraries\SchoolValidator;
use App\Models\InventarioAsignacionModel;
use App\Models\InventarioCategoriaModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use App\Models\InventarioResponsableModel;
use App\Models\InventarioUbicacionModel;
use App\Services\Inventario\InventarioAuditoriaService;
use App\Services\Inventario\InventarioCodigoService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Controlador REST de productos/activos de inventario (exclusivo ADMIN).
 */
final class ProductoController extends BaseApiController
{
    private const ESTADOS_FISICOS = ['NUEVO', 'BUENO', 'REGULAR', 'DANADO', 'EN_REPARACION'];
    private const ESTATUS_ADMIN   = ['ACTIVO', 'INACTIVO', 'EN_REPARACION', 'DADO_DE_BAJA', 'EXTRAVIADO'];

    private InventarioProductoModel $model;
    private InventarioAuditoriaService $auditoria;

    public function __construct()
    {
        $this->model = new InventarioProductoModel();
        $this->auditoria = new InventarioAuditoriaService();
    }

    public function index(): ResponseInterface
    {
        $filters = [
            'q'                      => trim((string) ($this->request->getGet('q') ?? '')),
            'id_categoria'           => $this->request->getGet('id_categoria'),
            'id_ubicacion'           => $this->request->getGet('id_ubicacion'),
            'id_responsable'         => $this->request->getGet('id_responsable'),
            'estado_fisico'          => strtoupper(trim((string) ($this->request->getGet('estado_fisico') ?? ''))),
            'estatus_administrativo' => strtoupper(trim((string) ($this->request->getGet('estatus_administrativo') ?? ''))),
        ];

        $items = $this->model->getAll($filters);
        return $this->jsonSuccess('Productos obtenidos correctamente.', ['items' => $items]);
    }

    public function show(int $id = 0): ResponseInterface
    {
        $item = $id > 0 ? $this->model->findById($id) : null;
        if (!$item) {
            return $this->jsonError('El producto solicitado no existe.', 404);
        }

        $movimientos = (new InventarioMovimientoModel())->getAll(['id_producto' => $id]);
        return $this->jsonSuccess('Producto obtenido correctamente.', [
            'item'        => $item,
            'movimientos' => $movimientos,
        ]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $validated = $this->validatePayload($payload, true);
        if (isset($validated['error'])) {
            return $this->jsonError($validated['error'], $validated['status'] ?? 422);
        }

        $fotoPath = $this->handlePhotoUpload();
        if (is_array($fotoPath) && isset($fotoPath['error'])) {
            return $this->jsonError($fotoPath['error'], 422);
        }

        $idUsuario = (int) $this->currentIdUsuario();
        $db = Database::connect();
        $db->transException(true)->transStart();

        // El código siempre se genera en backend (RN-INV-02) ignorando cualquier código enviado
        $codigo = (new InventarioCodigoService())->generarSiguienteCodigo();
        $ahora = date('Y-m-d H:i:s');

        $idProducto = $this->model->create([
            'codigo'                 => $codigo,
            'nombre'                 => $validated['nombre'],
            'id_categoria'           => $validated['id_categoria'],
            'descripcion'            => $validated['descripcion'],
            'marca'                  => $validated['marca'],
            'modelo'                 => $validated['modelo'],
            'numero_serie'           => $validated['numero_serie'],
            'fecha_adquisicion'      => $validated['fecha_adquisicion'],
            'costo_adquisicion'      => $validated['costo_adquisicion'],
            'estado_fisico'          => $validated['estado_fisico'],
            'estatus_administrativo' => $validated['estatus_administrativo'],
            'id_ubicacion'           => $validated['id_ubicacion'],
            'id_responsable'         => $validated['id_responsable'],
            'fotografia'             => is_string($fotoPath) ? $fotoPath : ($validated['fotografia'] ?: null),
            'observaciones'          => $validated['observaciones'],
            'fecha_registro'         => $ahora,
            'registrado_por'         => $idUsuario,
        ]);

        // Registrar asignación inicial si tiene responsable
        if ($validated['id_responsable'] !== null) {
            (new InventarioAsignacionModel())->create([
                'id_producto'      => $idProducto,
                'id_responsable'   => $validated['id_responsable'],
                'fecha_asignacion' => $ahora,
                'motivo'           => 'Asignación inicial al registrar artículo',
                'observaciones'    => $validated['observaciones'],
                'asignado_por'     => $idUsuario,
            ]);
        }

        // Registrar movimiento inicial ENTRADA
        (new InventarioMovimientoModel())->create([
            'id_producto'              => $idProducto,
            'codigo_producto'          => $codigo,
            'tipo_movimiento'          => 'ENTRADA',
            'id_ubicacion_nueva'       => $validated['id_ubicacion'],
            'ubicacion_nueva_texto'    => $validated['ubicacion_texto'],
            'id_responsable_nuevo'     => $validated['id_responsable'],
            'responsable_nuevo_texto'  => $validated['responsable_texto'],
            'estatus_nuevo'            => $validated['estatus_administrativo'],
            'fecha_movimiento'         => $ahora,
            'motivo'                   => 'Alta inicial de activo en inventario',
            'observaciones'            => $validated['observaciones'],
            'realizado_por'            => $idUsuario,
        ]);

        $this->auditoria->log(
            'inventario_productos',
            $idProducto,
            'CREATE',
            "Producto registrado: {$codigo} - {$validated['nombre']}",
            $idUsuario,
            null,
            ['codigo' => $codigo, 'nombre' => $validated['nombre']],
            $this->request->getIPAddress()
        );

        $db->transComplete();

        return $this->jsonCreated('Artículo registrado correctamente.', [
            'id_producto' => $idProducto,
            'codigo'      => $codigo,
        ]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('El artículo solicitado no existe.', 404);
        }

        $payload = $this->getPayload();
        $validated = $this->validatePayload($payload, false);
        if (isset($validated['error'])) {
            return $this->jsonError($validated['error'], $validated['status'] ?? 422);
        }

        $fotoPath = $this->handlePhotoUpload();
        if (is_array($fotoPath) && isset($fotoPath['error'])) {
            return $this->jsonError($fotoPath['error'], 422);
        }

        $updateData = [
            'nombre'            => $validated['nombre'],
            'id_categoria'      => $validated['id_categoria'],
            'descripcion'       => $validated['descripcion'],
            'marca'             => $validated['marca'],
            'modelo'            => $validated['modelo'],
            'numero_serie'      => $validated['numero_serie'],
            'fecha_adquisicion' => $validated['fecha_adquisicion'],
            'costo_adquisicion' => $validated['costo_adquisicion'],
            'estado_fisico'     => $validated['estado_fisico'],
            'observaciones'     => $validated['observaciones'],
        ];
        if (is_string($fotoPath)) {
            $updateData['fotografia'] = $fotoPath;
        }

        // Nunca se modifica el campo codigo en edición
        $this->model->update($id, $updateData);

        $this->auditoria->log(
            'inventario_productos',
            $id,
            'UPDATE',
            "Producto actualizado: {$actual['codigo']} - {$validated['nombre']}",
            (int) $this->currentIdUsuario(),
            $actual,
            $updateData,
            $this->request->getIPAddress()
        );

        return $this->jsonSuccess('Artículo actualizado correctamente.');
    }

    public function cambiarEstatus(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('El artículo solicitado no existe.', 404);
        }

        if ($actual['estatus_administrativo'] === 'DADO_DE_BAJA') {
            return $this->jsonError('Un artículo dado de baja no puede cambiar de estatus administrativo.', 409);
        }

        $payload = $this->getPayload();
        $nuevoEstatus = strtoupper(trim((string) ($payload['estatus_administrativo'] ?? '')));
        $estadoFisico = strtoupper(trim((string) ($payload['estado_fisico'] ?? $actual['estado_fisico'])));
        $motivo = SchoolValidator::cleanString($payload['motivo'] ?? '');

        if (!in_array($nuevoEstatus, self::ESTATUS_ADMIN, true) || $nuevoEstatus === 'DADO_DE_BAJA') {
            return $this->jsonError('Estatus administrativo inválido. Para dar de baja usa el módulo de Bajas.', 422);
        }
        if (!in_array($estadoFisico, self::ESTADOS_FISICOS, true)) {
            return $this->jsonError('Estado físico inválido.', 422);
        }
        if ($motivo === '') {
            return $this->jsonError('El motivo del cambio de estatus es obligatorio.', 422);
        }

        $idUsuario = (int) $this->currentIdUsuario();
        $db = Database::connect();
        $db->transException(true)->transStart();

        $db->table('inventario_productos')->where('id_producto', $id)->update([
            'estatus_administrativo' => $nuevoEstatus,
            'estado_fisico'          => $estadoFisico,
        ]);

        (new InventarioMovimientoModel())->create([
            'id_producto'              => $id,
            'codigo_producto'          => $actual['codigo'],
            'tipo_movimiento'          => 'CAMBIO_ESTATUS',
            'id_ubicacion_anterior'    => (int) $actual['id_ubicacion'],
            'ubicacion_anterior_texto' => $actual['ubicacion_nombre'],
            'id_ubicacion_nueva'       => (int) $actual['id_ubicacion'],
            'ubicacion_nueva_texto'    => $actual['ubicacion_nombre'],
            'estatus_anterior'         => $actual['estatus_administrativo'],
            'estatus_nuevo'            => $nuevoEstatus,
            'fecha_movimiento'         => date('Y-m-d H:i:s'),
            'motivo'                   => $motivo,
            'observaciones'            => "Estado físico: {$estadoFisico}",
            'realizado_por'            => $idUsuario,
        ]);

        $this->auditoria->log(
            'inventario_productos',
            $id,
            'CAMBIO_ESTATUS',
            "Cambio de estatus {$actual['codigo']}: {$actual['estatus_administrativo']} -> {$nuevoEstatus}",
            $idUsuario,
            ['estatus_administrativo' => $actual['estatus_administrativo'], 'estado_fisico' => $actual['estado_fisico']],
            ['estatus_administrativo' => $nuevoEstatus, 'estado_fisico' => $estadoFisico, 'motivo' => $motivo],
            $this->request->getIPAddress()
        );

        $db->transComplete();

        return $this->jsonSuccess('Estatus del artículo actualizado correctamente.');
    }

    private function validatePayload(array $payload, bool $isCreate): array
    {
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $idCategoria = (int) ($payload['id_categoria'] ?? 0);
        $idUbicacion = (int) ($payload['id_ubicacion'] ?? 0);
        $idResponsable = !empty($payload['id_responsable']) ? (int) $payload['id_responsable'] : null;
        $estadoFisico = strtoupper(trim((string) ($payload['estado_fisico'] ?? 'BUENO')));
        $estatusAdmin = strtoupper(trim((string) ($payload['estatus_administrativo'] ?? 'ACTIVO')));
        $fechaAdq = trim((string) ($payload['fecha_adquisicion'] ?? ''));
        $costo = $payload['costo_adquisicion'] ?? 0;

        if ($nombre === '') {
            return ['error' => 'El nombre del producto es obligatorio.'];
        }
        $cat = $idCategoria > 0 ? (new InventarioCategoriaModel())->findById($idCategoria) : null;
        if (!$cat) {
            return ['error' => 'Selecciona una categoría válida.'];
        }
        if ($isCreate && (int) $cat['activo'] !== 1) {
            return ['error' => 'La categoría seleccionada está inactiva.', 'status' => 409];
        }

        if (!in_array($estadoFisico, self::ESTADOS_FISICOS, true)) {
            return ['error' => 'Estado físico inválido.'];
        }
        if (!in_array($estatusAdmin, self::ESTATUS_ADMIN, true)) {
            return ['error' => 'Estatus administrativo inválido.'];
        }
        if ($fechaAdq !== '' && !SchoolValidator::isValidDate($fechaAdq)) {
            return ['error' => 'La fecha de adquisición es inválida.'];
        }
        if (!is_numeric($costo) || (float) $costo < 0) {
            return ['error' => 'El costo de adquisición debe ser un número mayor o igual a 0.'];
        }

        $ubicacionTexto = null;
        $responsableTexto = 'Sin asignar';

        if ($isCreate) {
            $ubic = $idUbicacion > 0 ? (new InventarioUbicacionModel())->findById($idUbicacion) : null;
            if (!$ubic || (int) $ubic['activo'] !== 1) {
                return ['error' => 'Selecciona una ubicación válida y activa.'];
            }
            $ubicacionTexto = $ubic['etiqueta_completa'];

            if ($idResponsable !== null) {
                $resp = (new InventarioResponsableModel())->findById($idResponsable);
                if (!$resp) {
                    return ['error' => 'El responsable seleccionado no existe.'];
                }
                if ($resp['estado'] !== 'ACTIVO') {
                    return ['error' => 'No se permite asignar a un responsable INACTIVO (RN-INV-08).', 'status' => 409];
                }
                $responsableTexto = $resp['nombre_completo'];
            }
        }

        return [
            'nombre'                 => $nombre,
            'id_categoria'           => $idCategoria,
            'descripcion'            => SchoolValidator::cleanString($payload['descripcion'] ?? ''),
            'marca'                  => SchoolValidator::cleanString($payload['marca'] ?? ''),
            'modelo'                 => SchoolValidator::cleanString($payload['modelo'] ?? ''),
            'numero_serie'           => SchoolValidator::cleanString($payload['numero_serie'] ?? ''),
            'fecha_adquisicion'      => $fechaAdq !== '' ? $fechaAdq : null,
            'costo_adquisicion'      => (float) $costo,
            'estado_fisico'          => $estadoFisico,
            'estatus_administrativo' => $estatusAdmin,
            'id_ubicacion'           => $idUbicacion,
            'ubicacion_texto'        => $ubicacionTexto,
            'id_responsable'         => $idResponsable,
            'responsable_texto'      => $responsableTexto,
            'fotografia'             => SchoolValidator::cleanString($payload['fotografia'] ?? ''),
            'observaciones'          => SchoolValidator::cleanString($payload['observaciones'] ?? ''),
        ];
    }

    private function handlePhotoUpload(): string|array|null
    {
        $file = $this->request->getFile('fotografia_archivo');
        if (!$file || !$file->isValid() || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $ext = strtolower((string) $file->getExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['error' => 'Formato de fotografía inválido. Solo se permiten JPG, PNG o WEBP.'];
        }
        if ($file->getSizeByUnit('mb') > 5) {
            return ['error' => 'La fotografía no debe superar los 5 MB.'];
        }

        $destDir = FCPATH . 'uploads/inventario';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($destDir, $newName);

        return 'uploads/inventario/' . $newName;
    }
}
