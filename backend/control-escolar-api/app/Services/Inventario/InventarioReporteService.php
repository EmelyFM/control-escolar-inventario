<?php

declare(strict_types=1);

namespace App\Services\Inventario;

use App\Models\InventarioBajaModel;
use App\Models\InventarioMantenimientoModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioProductoModel;
use FPDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Servicio generador de los 10 reportes de inventario en PDF (FPDF) y Excel (PhpSpreadsheet).
 */
final class InventarioReporteService
{
    public const TIPOS = [
        'GENERAL'         => 'Inventario General de Activos Escolares',
        'CATEGORIA'       => 'Inventario por Categoría',
        'UBICACION'       => 'Inventario por Ubicación',
        'RESPONSABLE'     => 'Inventario por Responsable',
        'ACTIVOS'         => 'Inventario de Artículos Activos',
        'INACTIVOS'       => 'Inventario de Artículos Inactivos',
        'EN_REPARACION'   => 'Artículos en Reparación',
        'DADOS_DE_BAJA'   => 'Artículos Dados de Baja',
        'MOVIMIENTOS'     => 'Historial de Movimientos de Inventario',
        'MANTENIMIENTOS'  => 'Historial de Mantenimientos',
    ];

    public function obtenerDatos(string $tipo, array $filters = []): array
    {
        $tipo = strtoupper(trim($tipo));
        if (!isset(self::TIPOS[$tipo])) {
            $tipo = 'GENERAL';
        }

        $productoModel = new InventarioProductoModel();
        $movimientoModel = new InventarioMovimientoModel();
        $mantenimientoModel = new InventarioMantenimientoModel();
        $bajaModel = new InventarioBajaModel();

        switch ($tipo) {
            case 'ACTIVOS':
                $filters['estatus_administrativo'] = 'ACTIVO';
                $rows = $productoModel->getAll($filters);
                break;
            case 'INACTIVOS':
                $filters['estatus_administrativo'] = 'INACTIVO';
                $rows = $productoModel->getAll($filters);
                break;
            case 'EN_REPARACION':
                $filters['estatus_administrativo'] = 'EN_REPARACION';
                $rows = $productoModel->getAll($filters);
                break;
            case 'DADOS_DE_BAJA':
                $rows = $bajaModel->getAll($filters);
                break;
            case 'MOVIMIENTOS':
                $rows = $movimientoModel->getAll($filters);
                break;
            case 'MANTENIMIENTOS':
                $rows = $mantenimientoModel->getAll($filters);
                break;
            default:
                $rows = $productoModel->getAll($filters);
                break;
        }

        return [
            'tipo'   => $tipo,
            'titulo' => self::TIPOS[$tipo],
            'rows'   => $rows,
        ];
    }

    public function generarPdf(string $tipo, array $filters = []): string
    {
        $info = $this->obtenerDatos($tipo, $filters);
        $tipo = $info['tipo'];
        $titulo = $info['titulo'];
        $rows = $info['rows'];

        $txt = static function (mixed $v): string {
            $s = (string) ($v ?? '');
            $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
            return $c !== false ? $c : $s;
        };

        $pdf = new FPDF('L', 'mm', 'Letter');
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();

        // Encabezado institucional
        $pdf->SetFillColor(27, 57, 106);
        $pdf->Rect(12, 12, 255, 20, 'F');
        $pdf->SetFillColor(122, 28, 51);
        $pdf->Rect(12, 32, 255, 2, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetXY(16, 15);
        $pdf->Cell(200, 6, $txt('ESCUELA TELESECUNDARIA — SISTEMA DE CONTROL ESCOLAR'), 0, 1);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetX(16);
        $pdf->Cell(200, 6, $txt($titulo), 0, 0);

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetXY(205, 16);
        $pdf->Cell(58, 5, $txt('Fecha: ' . date('d/m/Y H:i')), 0, 1, 'R');
        $pdf->SetX(205);
        $pdf->Cell(58, 5, $txt('Registros: ' . count($rows)), 0, 1, 'R');

        $pdf->SetY(38);
        $pdf->SetTextColor(30, 30, 30);

        if ($tipo === 'MOVIMIENTOS') {
            $headers = ['Código', 'Artículo', 'Tipo', 'Ubic. Anterior', 'Ubic. Nueva', 'Responsable Nvo.', 'Fecha', 'Motivo'];
            $widths = [24, 42, 32, 38, 38, 34, 24, 23];
        } elseif ($tipo === 'MANTENIMIENTOS') {
            $headers = ['Código', 'Artículo', 'Tipo', 'Estado', 'F. Reporte', 'F. Fin', 'Costo', 'Descripción del daño'];
            $widths = [24, 46, 26, 26, 24, 24, 22, 63];
        } elseif ($tipo === 'DADOS_DE_BAJA') {
            $headers = ['Código', 'Artículo', 'Categoría', 'Estado Físico', 'Fecha Baja', 'Autorizó', 'Motivo de Baja'];
            $widths = [24, 48, 34, 28, 24, 38, 59];
        } else {
            $headers = ['Código', 'Artículo', 'Categoría', 'Ubicación', 'Responsable', 'Estado Físico', 'Estatus Admin.'];
            $widths = [24, 52, 34, 54, 40, 25, 26];
        }

        // Cabecera de tabla
        $pdf->SetFillColor(235, 240, 248);
        $pdf->SetFont('Arial', 'B', 8);
        foreach ($headers as $i => $h) {
            $pdf->Cell($widths[$i], 7, $txt($h), 1, 0, 'C', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Arial', '', 7.5);
        if ($rows === []) {
            $pdf->Cell(array_sum($widths), 8, $txt('No hay registros que coincidan con los filtros seleccionados.'), 1, 1, 'C');
        } else {
            foreach ($rows as $r) {
                if ($tipo === 'MOVIMIENTOS') {
                    $vals = [
                        $r['codigo_producto'] ?? '',
                        mb_strimwidth((string) ($r['producto_nombre'] ?? ''), 0, 26, '...'),
                        $r['tipo_movimiento'] ?? '',
                        mb_strimwidth((string) ($r['ubicacion_anterior_texto'] ?? '-'), 0, 24, '...'),
                        mb_strimwidth((string) ($r['ubicacion_nueva_texto'] ?? '-'), 0, 24, '...'),
                        mb_strimwidth((string) ($r['responsable_nuevo_texto'] ?? '-'), 0, 22, '...'),
                        substr((string) ($r['fecha_movimiento'] ?? ''), 0, 10),
                        mb_strimwidth((string) ($r['motivo'] ?? ''), 0, 15, '...'),
                    ];
                } elseif ($tipo === 'MANTENIMIENTOS') {
                    $vals = [
                        $r['codigo_producto'] ?? '',
                        mb_strimwidth((string) ($r['producto_nombre'] ?? ''), 0, 28, '...'),
                        $r['tipo_mantenimiento'] ?? '',
                        $r['estado_mantenimiento'] ?? '',
                        $r['fecha_reporte'] ?? '',
                        $r['fecha_finalizacion'] ?? '-',
                        '$' . number_format((float) ($r['costo'] ?? 0), 2),
                        mb_strimwidth((string) ($r['descripcion_dano'] ?? ''), 0, 40, '...'),
                    ];
                } elseif ($tipo === 'DADOS_DE_BAJA') {
                    $vals = [
                        $r['codigo_producto'] ?? '',
                        mb_strimwidth((string) ($r['producto_nombre'] ?? ''), 0, 30, '...'),
                        mb_strimwidth((string) ($r['categoria_nombre'] ?? ''), 0, 22, '...'),
                        $r['estado_fisico'] ?? '',
                        $r['fecha_baja'] ?? '',
                        mb_strimwidth((string) ($r['autorizado_por_nombre'] ?? ''), 0, 24, '...'),
                        mb_strimwidth((string) ($r['motivo_baja'] ?? ''), 0, 38, '...'),
                    ];
                } else {
                    $vals = [
                        $r['codigo'] ?? '',
                        mb_strimwidth((string) ($r['nombre'] ?? ''), 0, 32, '...'),
                        mb_strimwidth((string) ($r['categoria_nombre'] ?? ''), 0, 22, '...'),
                        mb_strimwidth((string) ($r['ubicacion_nombre'] ?? ''), 0, 34, '...'),
                        mb_strimwidth((string) ($r['responsable_nombre'] ?? 'Sin asignar'), 0, 25, '...'),
                        $r['estado_fisico'] ?? '',
                        $r['estatus_administrativo'] ?? '',
                    ];
                }

                foreach ($vals as $i => $val) {
                    $pdf->Cell($widths[$i], 6.5, $txt($val), 1, 0, $i === 0 ? 'C' : 'L');
                }
                $pdf->Ln();
            }
        }

        // Firmas institucionales
        $pdf->Ln(14);
        if ($pdf->GetY() > 175) {
            $pdf->AddPage();
            $pdf->Ln(10);
        }
        $ySig = $pdf->GetY();
        $pdf->Line(35, $ySig, 115, $ySig);
        $pdf->Line(160, $ySig, 240, $ySig);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetXY(35, $ySig + 2);
        $pdf->Cell(80, 5, $txt('Director del Plantel (ADMIN)'), 0, 0, 'C');
        $pdf->SetXY(160, $ySig + 2);
        $pdf->Cell(80, 5, $txt('Responsable de Inventario Escolar'), 0, 0, 'C');

        return $pdf->Output('S', 'reporte_inventario.pdf');
    }

    public function generarExcel(string $tipo, array $filters = []): string
    {
        $info = $this->obtenerDatos($tipo, $filters);
        $tipo = $info['tipo'];
        $titulo = $info['titulo'];
        $rows = $info['rows'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventario');

        $sheet->setCellValue('A1', 'ESCUELA TELESECUNDARIA — ' . $titulo);
        $sheet->setCellValue('A2', 'Generado: ' . date('Y-m-d H:i:s'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        if ($tipo === 'MOVIMIENTOS') {
            $headers = ['Código', 'Artículo', 'Categoría', 'Tipo Movimiento', 'Ubicación Anterior', 'Ubicación Nueva', 'Responsable Anterior', 'Responsable Nuevo', 'Fecha', 'Motivo', 'Usuario'];
        } elseif ($tipo === 'MANTENIMIENTOS') {
            $headers = ['Código', 'Artículo', 'Tipo', 'Estado', 'Fecha Reporte', 'Fecha Finalización', 'Costo', 'Responsable', 'Descripción del Daño', 'Observaciones'];
        } elseif ($tipo === 'DADOS_DE_BAJA') {
            $headers = ['Código', 'Artículo', 'Categoría', 'Ubicación', 'Estado Físico', 'Fecha Baja', 'Autorizado Por', 'Motivo de Baja', 'Observaciones'];
        } else {
            $headers = ['Código', 'Artículo', 'Categoría', 'Marca', 'Modelo', 'No. Serie', 'Ubicación', 'Responsable', 'Estado Físico', 'Estatus Administrativo', 'Costo Adquisición', 'Fecha Adquisición'];
        }

        $colCount = count($headers);
        $colLetter = static function (int $idx): string {
            return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
        };

        foreach ($headers as $i => $h) {
            $cell = $colLetter($i) . '4';
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1B396A');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $rowNum = 5;
        foreach ($rows as $r) {
            if ($tipo === 'MOVIMIENTOS') {
                $vals = [
                    $r['codigo_producto'] ?? '',
                    $r['producto_nombre'] ?? '',
                    $r['categoria_nombre'] ?? '',
                    $r['tipo_movimiento'] ?? '',
                    $r['ubicacion_anterior_texto'] ?? '',
                    $r['ubicacion_nueva_texto'] ?? '',
                    $r['responsable_anterior_texto'] ?? '',
                    $r['responsable_nuevo_texto'] ?? '',
                    $r['fecha_movimiento'] ?? '',
                    $r['motivo'] ?? '',
                    $r['usuario_nombre'] ?? '',
                ];
            } elseif ($tipo === 'MANTENIMIENTOS') {
                $vals = [
                    $r['codigo_producto'] ?? '',
                    $r['producto_nombre'] ?? '',
                    $r['tipo_mantenimiento'] ?? '',
                    $r['estado_mantenimiento'] ?? '',
                    $r['fecha_reporte'] ?? '',
                    $r['fecha_finalizacion'] ?? '',
                    (float) ($r['costo'] ?? 0),
                    $r['responsable_nombre'] ?? '',
                    $r['descripcion_dano'] ?? '',
                    $r['observaciones'] ?? '',
                ];
            } elseif ($tipo === 'DADOS_DE_BAJA') {
                $vals = [
                    $r['codigo_producto'] ?? '',
                    $r['producto_nombre'] ?? '',
                    $r['categoria_nombre'] ?? '',
                    $r['ubicacion_nombre'] ?? '',
                    $r['estado_fisico'] ?? '',
                    $r['fecha_baja'] ?? '',
                    $r['autorizado_por_nombre'] ?? '',
                    $r['motivo_baja'] ?? '',
                    $r['observaciones'] ?? '',
                ];
            } else {
                $vals = [
                    $r['codigo'] ?? '',
                    $r['nombre'] ?? '',
                    $r['categoria_nombre'] ?? '',
                    $r['marca'] ?? '',
                    $r['modelo'] ?? '',
                    $r['numero_serie'] ?? '',
                    $r['ubicacion_nombre'] ?? '',
                    $r['responsable_nombre'] ?? 'Sin asignar',
                    $r['estado_fisico'] ?? '',
                    $r['estatus_administrativo'] ?? '',
                    (float) ($r['costo_adquisicion'] ?? 0),
                    $r['fecha_adquisicion'] ?? '',
                ];
            }

            foreach ($vals as $i => $val) {
                $sheet->setCellValue($colLetter($i) . $rowNum, $val);
            }
            $rowNum++;
        }

        for ($i = 0; $i < $colCount; $i++) {
            $sheet->getColumnDimension($colLetter($i))->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return (string) ob_get_clean();
    }
}
