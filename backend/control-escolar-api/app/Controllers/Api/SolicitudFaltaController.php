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
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        // Encabezado institucional
        $pdf->SetFillColor(27, 57, 106);
        $pdf->Rect(12, 12, 255, 20, 'F');
        $pdf->SetFillColor(122, 28, 51);
        $pdf->Rect(12, 32, 255, 2, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetXY(16, 15);
        $pdf->Cell(195, 6, $txt('ESCUELA TELESECUNDARIA — CONTROL ESCOLAR'), 0, 1);
        $pdf->SetFont('Arial', '', 10);
        $pdf->SetX(16);
        $pdf->Cell(195, 6, $txt('Lista de Solicitudes de Faltas de Docentes'), 0, 0);

        $pdf->SetFont('Arial', '', 9);
        $pdf->SetXY(205, 16);
        $pdf->Cell(58, 5, $txt('Fecha: ' . date('d/m/Y H:i')), 0, 1, 'R');
        $pdf->SetX(205);
        $pdf->Cell(58, 5, $txt('Registros: ' . count($items)), 0, 1, 'R');

        $pdf->SetY(38);
        $pdf->SetTextColor(30, 30, 30);

        $headers = ['#', 'Docente', 'Fecha Falta', 'Motivo', 'Estado', 'Respuesta', 'Confirmado Por', 'F. Confirmación'];
        $widths = [10, 56, 24, 55, 24, 38, 28, 20];

        $pdf->SetFillColor(235, 240, 248);
        $pdf->SetFont('Arial', 'B', 8);
        foreach ($headers as $i => $h) {
            $pdf->Cell($widths[$i], 7, $txt($h), 1, 0, 'C', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Arial', '', 7.5);
        if ($items === []) {
            $pdf->Cell(array_sum($widths), 8, $txt('No hay solicitudes registradas con los filtros aplicados.'), 1, 1, 'C');
        } else {
            foreach ($items as $idx => $r) {
                $vals = [
                    (string) ($idx + 1),
                    mb_strimwidth((string) ($r['docente_nombre'] ?? ''), 0, 34, '...'),
                    (string) ($r['fecha_falta'] ?? ''),
                    mb_strimwidth((string) ($r['motivo'] ?: '-'), 0, 34, '...'),
                    (string) ($r['estado'] ?? ''),
                    mb_strimwidth((string) ($r['mensaje_respuesta'] ?? ''), 0, 24, '...'),
                    mb_strimwidth((string) ($r['confirmado_por_nombre'] ?: '-'), 0, 18, '...'),
                    $r['fecha_confirmacion'] ? substr((string) $r['fecha_confirmacion'], 0, 10) : '-',
                ];
                foreach ($vals as $i => $val) {
                    $pdf->Cell($widths[$i], 6.5, $txt($val), 1, 0, $i === 0 || $i === 2 || $i === 4 ? 'C' : 'L');
                }
                $pdf->Ln();
            }
        }

        // Dos cuadros vacíos para firma del Director y firma del Docente
        $pdf->Ln(8);
        if ($pdf->GetY() > 155) {
            $pdf->AddPage();
        }
        $yBox = $pdf->GetY() + 2;
        $boxWidth = 95;
        $boxHeight = 28;

        // Cuadro vacío 1: Director
        $pdf->Rect(25, $yBox, $boxWidth, $boxHeight);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetXY(25, $yBox + $boxHeight + 2);
        $pdf->Cell($boxWidth, 5, $txt('Firma del Director'), 0, 0, 'C');

        // Cuadro vacío 2: Docente
        $pdf->Rect(158, $yBox, $boxWidth, $boxHeight);
        $pdf->SetXY(158, $yBox + $boxHeight + 2);
        $pdf->Cell($boxWidth, 5, $txt('Firma del Docente'), 0, 0, 'C');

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

        $headers = ['#', 'Docente', 'Fecha de Falta', 'Año', 'Motivo', 'Estado', 'Mensaje de Respuesta', 'Confirmado Por', 'Fecha Confirmación'];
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
            ];
            foreach ($vals as $i => $val) {
                $sheet->setCellValue($colLetter($i) . $rowNum, $val);
            }
            $rowNum++;
        }

        for ($i = 0; $i < count($headers); $i++) {
            $sheet->getColumnDimension($colLetter($i))->setAutoSize(true);
        }

        // Dos cuadros vacíos con borde para firmas (Director y Docente)
        $sigTop = $rowNum + 2;
        $sigBottom = $sigTop + 3;

        $sheet->mergeCells("B{$sigTop}:D{$sigBottom}");
        $sheet->getStyle("B{$sigTop}:D{$sigBottom}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        $sheet->setCellValue('B' . ($sigBottom + 1), 'Firma del Director');
        $sheet->mergeCells('B' . ($sigBottom + 1) . ':D' . ($sigBottom + 1));
        $sheet->getStyle('B' . ($sigBottom + 1))->getFont()->setBold(true);
        $sheet->getStyle('B' . ($sigBottom + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("F{$sigTop}:H{$sigBottom}");
        $sheet->getStyle("F{$sigTop}:H{$sigBottom}")->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        $sheet->setCellValue('F' . ($sigBottom + 1), 'Firma del Docente');
        $sheet->mergeCells('F' . ($sigBottom + 1) . ':H' . ($sigBottom + 1));
        $sheet->getStyle('F' . ($sigBottom + 1))->getFont()->setBold(true);
        $sheet->getStyle('F' . ($sigBottom + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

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
