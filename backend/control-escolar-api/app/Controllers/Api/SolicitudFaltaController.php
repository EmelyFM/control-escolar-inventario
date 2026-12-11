<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\SolicitudFaltaDocenteModel;
use CodeIgniter\HTTP\ResponseInterface;
use FPDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Controlador REST de solicitudes de faltas de docentes y exportación PDF/Excel con cuadros de firma.
 */
final class SolicitudFaltaController extends BaseApiController
{
    private SolicitudFaltaDocenteModel $model;

    public function __construct()
    {
        $this->model = new SolicitudFaltaDocenteModel();
    }

    public function index(): ResponseInterface
    {
        $filters = $this->extractFilters();

        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            if (!$idDocente) {
                return $this->jsonSuccess('Sin perfil docente vinculado.', ['items' => []]);
            }
            $filters['id_docente'] = $idDocente;
        }

        $items = $this->model->getAll($filters);
        return $this->jsonSuccess('Solicitudes obtenidas correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $idDocente = $this->currentIdDocente();
        if (!$idDocente) {
            return $this->jsonError('Tu usuario no tiene un perfil docente vinculado.', 422);
        }

        $payload = $this->getPayload();
        $fechaFalta = trim((string) ($payload['fecha_falta'] ?? ''));
        $motivo = SchoolValidator::cleanString($payload['motivo'] ?? '');

        if (!SchoolValidator::isValidDate($fechaFalta)) {
            return $this->jsonError('Selecciona una fecha válida para la falta.', 422);
        }

        $anioActual = (int) date('Y');
        $anioFecha = (int) substr($fechaFalta, 0, 4);
        if ($anioFecha !== $anioActual) {
            return $this->jsonError("La fecha de la falta debe corresponder al presente año ({$anioActual}).", 422);
        }

        if ($this->model->existsFechaActiva($idDocente, $fechaFalta)) {
            return $this->jsonError('Ya registraste una solicitud para esa fecha.', 409);
        }

        $id = $this->model->create([
            'id_docente'  => $idDocente,
            'fecha_falta' => $fechaFalta,
            'anio'        => $anioFecha,
            'motivo'      => $motivo,
        ]);

        return $this->jsonCreated('Su solicitud está pendiente de confirmación por el Director.', [
            'id_solicitud' => $id,
            'estado'       => 'PENDIENTE',
        ]);
    }

    public function confirmar(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La solicitud especificada no existe.', 404);
        }
        if ($actual['estado'] === 'ACEPTADA') {
            return $this->jsonError('Esta solicitud ya fue confirmada previamente.', 409);
        }

        $this->model->resolver($id, 'ACEPTADA', 'Se aceptó su solicitud', (int) $this->currentIdUsuario());
        return $this->jsonSuccess('Solicitud confirmada. Se notificó al docente que se aceptó su solicitud.');
    }

    public function rechazar(int $id = 0): ResponseInterface
    {
        $actual = $id > 0 ? $this->model->findById($id) : null;
        if (!$actual) {
            return $this->jsonError('La solicitud especificada no existe.', 404);
        }

        $payload = $this->getPayload();
        $motivo = SchoolValidator::cleanString($payload['mensaje_respuesta'] ?? '');
        $mensaje = $motivo !== '' ? $motivo : 'Solicitud rechazada por Dirección';

        $this->model->resolver($id, 'RECHAZADA', $mensaje, (int) $this->currentIdUsuario());
        return $this->jsonSuccess('Solicitud actualizada como rechazada.');
    }

    public function exportarPdf(): ResponseInterface
    {
        $items = $this->model->getAll($this->extractFilters());

        $txt = static function (mixed $v): string {
            $s = (string) ($v ?? '');
            $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
            return $c !== false ? $c : $s;
        };

        $pdf = new FPDF('L', 'mm', 'Letter');
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // Encabezado institucional (ancho útil: 259 mm en Letter Landscape)
        $pdf->SetFillColor(27, 57, 106);
        $pdf->Rect(10, 10, 259, 20, 'F');
        $pdf->SetFillColor(122, 28, 51);
        $pdf->Rect(10, 30, 259, 2, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetXY(14, 13);
        $pdf->Cell(195, 6, $txt('ESCUELA TELESECUNDARIA — CONTROL ESCOLAR'), 0, 1);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetX(14);
        $pdf->Cell(195, 6, $txt('Lista de Solicitudes de Faltas de Docentes'), 0, 0);

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetXY(207, 14);
        $pdf->Cell(58, 5, $txt('Fecha: ' . date('d/m/Y H:i')), 0, 1, 'R');
        $pdf->SetX(207);
        $pdf->Cell(58, 5, $txt('Registros: ' . count($items)), 0, 1, 'R');

        $pdf->SetY(36);
        $pdf->SetTextColor(30, 30, 30);

        $headers = ['#', 'Docente', 'Fecha Falta', 'Motivo', 'Estado', 'Respuesta', 'Confirmado Por', 'F. Confirmación', 'Firma del Docente'];
        $widths = [8, 48, 22, 48, 22, 36, 27, 20, 28];

        $drawTableHeader = static function () use ($pdf, $headers, $widths, $txt): void {
            $pdf->SetFillColor(235, 240, 248);
            $pdf->SetFont('Arial', 'B', 7.5);
            foreach ($headers as $i => $h) {
                $pdf->Cell($widths[$i], 7, $txt($h), 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetFont('Arial', '', 7.5);
        };

        $calcLines = static function (float $w, string $text) use ($pdf): int {
            $maxW = max(2.0, $w - 2.0);
            $paragraphs = explode("\n", str_replace("\r", '', $text));
            $lines = 0;
            foreach ($paragraphs as $p) {
                $words = preg_split('/\s+/', trim($p)) ?: [''];
                $line = '';
                foreach ($words as $word) {
                    $test = $line === '' ? $word : $line . ' ' . $word;
                    if ($pdf->GetStringWidth($test) <= $maxW) {
                        $line = $test;
                    } else {
                        if ($line !== '') {
                            $lines++;
                        }
                        // Si una palabra sola supera el ancho de la celda, dividirla
                        while ($pdf->GetStringWidth($word) > $maxW && strlen($word) > 1) {
                            $cut = '';
                            for ($k = 0; $k < strlen($word); $k++) {
                                if ($pdf->GetStringWidth($cut . $word[$k]) > $maxW) {
                                    break;
                                }
                                $cut .= $word[$k];
                            }
                            $lines++;
                            $word = substr($word, max(1, strlen($cut)));
                        }
                        $line = $word;
                    }
                }
                $lines++;
            }
            return max(1, $lines);
        };

        $drawTableHeader();

        if ($items === []) {
            $pdf->Cell(array_sum($widths), 10, $txt('No hay solicitudes registradas con los filtros aplicados.'), 1, 1, 'C');
        } else {
            foreach ($items as $idx => $r) {
                $vals = [
                    $txt((string) ($idx + 1)),
                    $txt((string) ($r['docente_nombre'] ?? '')),
                    $txt((string) ($r['fecha_falta'] ?? '')),
                    $txt((string) ($r['motivo'] ?: '-')),
                    $txt((string) ($r['estado'] ?? '')),
                    $txt((string) ($r['mensaje_respuesta'] ?? '')),
                    $txt((string) ($r['confirmado_por_nombre'] ?: '-')),
                    $txt($r['fecha_confirmacion'] ? substr((string) $r['fecha_confirmacion'], 0, 10) : '-'),
                    '',
                ];

                $maxLines = 1;
                foreach ($vals as $i => $val) {
                    if ($val !== '') {
                        $maxLines = max($maxLines, $calcLines((float) $widths[$i], $val));
                    }
                }
                $lineH = 4.2;
                $rowH = max(10.0, $maxLines * $lineH + 2.0);

                if ($pdf->GetY() + $rowH > 198) {
                    $pdf->AddPage();
                    $drawTableHeader();
                }

                $xStart = 10.0;
                $yStart = $pdf->GetY();
                $x = $xStart;
                foreach ($vals as $i => $val) {
                    $w = (float) $widths[$i];
                    $pdf->Rect($x, $yStart, $w, $rowH);
                    if ($val !== '') {
                        $align = in_array($i, [0, 2, 4, 7], true) ? 'C' : 'L';
                        $pdf->SetXY($x + 0.8, $yStart + 1.0);
                        $pdf->MultiCell($w - 1.6, $lineH, $val, 0, $align);
                    }
                    $x += $w;
                }
                $pdf->SetXY($xStart, $yStart + $rowH);
            }
        }

        // Cuadro vacío abajo de la tabla para firma de confirmación del Director
        if ($pdf->GetY() + 40 > 202) {
            $pdf->AddPage();
        }
        $yBox = $pdf->GetY() + 6;
        $boxWidth = 100;
        $boxHeight = 26;
        $xBox = 89.5;

        $pdf->Rect($xBox, $yBox, $boxWidth, $boxHeight);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetXY($xBox, $yBox + $boxHeight + 2);
        $pdf->Cell($boxWidth, 5, $txt('Firma de Confirmación del Director'), 0, 0, 'C');

        $content = $pdf->Output('S', 'solicitudes_faltas_docentes.pdf');
        $filename = 'solicitudes_faltas_docentes_' . date('Ymd_His') . '.pdf';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($content);
    }

    public function exportarExcel(): ResponseInterface
    {
        $items = $this->model->getAll($this->extractFilters());

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Solicitudes Faltas');

        $sheet->setCellValue('A1', 'ESCUELA TELESECUNDARIA — LISTA DE SOLICITUDES DE FALTAS DE DOCENTES');
        $sheet->setCellValue('A2', 'Generado: ' . date('Y-m-d H:i:s'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = ['#', 'Docente', 'Fecha de Falta', 'Año', 'Motivo', 'Estado', 'Mensaje de Respuesta', 'Confirmado Por', 'Fecha Confirmación', 'Firma del Docente'];
        $colLetter = static fn (int $idx): string => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);

        foreach ($headers as $i => $h) {
            $cell = $colLetter($i) . '4';
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1B396A');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $rowNum = 5;
        foreach ($items as $idx => $r) {
            $vals = [
                $idx + 1,
                $r['docente_nombre'] ?? '',
                $r['fecha_falta'] ?? '',
                (int) ($r['anio'] ?? date('Y')),
                $r['motivo'] ?: '-',
                $r['estado'] ?? '',
                $r['mensaje_respuesta'] ?? '',
                $r['confirmado_por_nombre'] ?: '-',
                $r['fecha_confirmacion'] ?: '-',
                '',
            ];
            foreach ($vals as $i => $val) {
                $sheet->setCellValue($colLetter($i) . $rowNum, $val);
            }
            $sheet->getRowDimension($rowNum)->setRowHeight(24);
            $sheet->getStyle("J{$rowNum}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
            $rowNum++;
        }

        for ($i = 0; $i < count($headers); $i++) {
            $sheet->getColumnDimension($colLetter($i))->setAutoSize(true);
        }
        $sheet->getColumnDimension('J')->setAutoSize(false);
        $sheet->getColumnDimension('J')->setWidth(24);

        // Cuadro vacío abajo de la tabla para firma de confirmación del Director
        $sigTop = $rowNum + 2;
        $sigBottom = $sigTop + 3;

        $sheet->mergeCells("D{$sigTop}:G{$sigBottom}");
        $sheet->getStyle("D{$sigTop}:G{$sigBottom}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        $sheet->setCellValue('D' . ($sigBottom + 1), 'Firma de Confirmación del Director');
        $sheet->mergeCells('D' . ($sigBottom + 1) . ':G' . ($sigBottom + 1));
        $sheet->getStyle('D' . ($sigBottom + 1))->getFont()->setBold(true);
        $sheet->getStyle('D' . ($sigBottom + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        $filename = 'solicitudes_faltas_docentes_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($content);
    }

    private function extractFilters(): array
    {
        $estado = strtoupper(trim((string) ($this->request->getGet('estado') ?? '')));
        if (!in_array($estado, ['PENDIENTE', 'ACEPTADA', 'RECHAZADA'], true)) {
            $estado = '';
        }

        return [
            'estado'       => $estado,
            'id_docente'   => $this->request->getGet('id_docente'),
            'anio'         => $this->request->getGet('anio'),
            'fecha_inicio' => trim((string) ($this->request->getGet('fecha_inicio') ?? '')),
            'fecha_fin'    => trim((string) ($this->request->getGet('fecha_fin') ?? '')),
        ];
    }
}
