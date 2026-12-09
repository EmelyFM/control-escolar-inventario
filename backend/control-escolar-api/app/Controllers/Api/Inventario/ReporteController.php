<?php

declare(strict_types=1);

namespace App\Controllers\Api\Inventario;

use App\Controllers\Api\BaseApiController;
use App\Services\Inventario\InventarioAuditoriaService;
use App\Services\Inventario\InventarioReporteService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de reportes filtrados de inventario en JSON, PDF (FPDF) y Excel (PhpSpreadsheet).
 */
final class ReporteController extends BaseApiController
{
    public function datos(): ResponseInterface
    {
        $tipo = (string) ($this->request->getGet('tipo') ?? 'GENERAL');
        $filters = $this->extractFilters();
        $data = (new InventarioReporteService())->obtenerDatos($tipo, $filters);

        return $this->jsonSuccess('Datos de reporte obtenidos correctamente.', $data);
    }

    public function pdf(): ResponseInterface
    {
        $tipo = (string) ($this->request->getGet('tipo') ?? 'GENERAL');
        $filters = $this->extractFilters();

        $service = new InventarioReporteService();
        $content = $service->generarPdf($tipo, $filters);

        (new InventarioAuditoriaService())->log(
            'inventario_productos',
            null,
            'REPORTE_PDF',
            'Generación de reporte PDF: ' . strtoupper($tipo),
            (int) $this->currentIdUsuario(),
            null,
            $filters,
            $this->request->getIPAddress()
        );

        $filename = 'inventario_' . strtolower(preg_replace('/[^A-Za-z0-9_]/', '', $tipo)) . '_' . date('Ymd_His') . '.pdf';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($content);
    }

    public function excel(): ResponseInterface
    {
        $tipo = (string) ($this->request->getGet('tipo') ?? 'GENERAL');
        $filters = $this->extractFilters();

        $service = new InventarioReporteService();
        $content = $service->generarExcel($tipo, $filters);

        (new InventarioAuditoriaService())->log(
            'inventario_productos',
            null,
            'REPORTE_EXCEL',
            'Generación de reporte Excel: ' . strtoupper($tipo),
            (int) $this->currentIdUsuario(),
            null,
            $filters,
            $this->request->getIPAddress()
        );

        $filename = 'inventario_' . strtolower(preg_replace('/[^A-Za-z0-9_]/', '', $tipo)) . '_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($content);
    }

    private function extractFilters(): array
    {
        return [
            'id_categoria'           => $this->request->getGet('id_categoria'),
            'id_ubicacion'           => $this->request->getGet('id_ubicacion'),
            'id_responsable'         => $this->request->getGet('id_responsable'),
            'estado_fisico'          => strtoupper(trim((string) ($this->request->getGet('estado_fisico') ?? ''))),
            'estatus_administrativo' => strtoupper(trim((string) ($this->request->getGet('estatus_administrativo') ?? ''))),
            'tipo_movimiento'        => strtoupper(trim((string) ($this->request->getGet('tipo_movimiento') ?? ''))),
            'tipo_mantenimiento'     => strtoupper(trim((string) ($this->request->getGet('tipo_mantenimiento') ?? ''))),
            'estado_mantenimiento'   => strtoupper(trim((string) ($this->request->getGet('estado_mantenimiento') ?? ''))),
            'fecha_inicio'           => trim((string) ($this->request->getGet('fecha_inicio') ?? '')),
            'fecha_fin'              => trim((string) ($this->request->getGet('fecha_fin') ?? '')),
            'q'                      => trim((string) ($this->request->getGet('q') ?? '')),
        ];
    }
}
