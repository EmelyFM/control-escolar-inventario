<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\DocenteModel;
use App\Models\ReporteModel;
use CodeIgniter\HTTP\ResponseInterface;
use FPDF;

/**
 * Controlador REST de boletas individuales PDF con FPDF y estadísticas académicas (RF-01, RF-08).
 */
final class ReporteController extends BaseApiController
{
    private ReporteModel $model;
    private DocenteModel $docenteModel;

    public function __construct()
    {
        $this->model = new ReporteModel();
        $this->docenteModel = new DocenteModel();
    }

    public function listBoletas(): ResponseInterface
    {
        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            if (!$idDocente) {
                return $this->jsonSuccess('Sin perfil docente vinculado.', ['items' => []]);
            }
            $items = $this->model->getAlumnosParaBoletas(null, null, $idDocente);
            return $this->jsonSuccess('Alumnos obtenidos correctamente.', ['items' => $items]);
        }

        $idCicloRaw = $this->request->getGet('id_ciclo');
        $idGrupoRaw = $this->request->getGet('id_grupo');
        $idCiclo = SchoolValidator::isPositiveInt($idCicloRaw) ? (int) $idCicloRaw : null;
        $idGrupo = SchoolValidator::isPositiveInt($idGrupoRaw) ? (int) $idGrupoRaw : null;

        $items = $this->model->getAlumnosParaBoletas($idCiclo, $idGrupo, null);
        return $this->jsonSuccess('Alumnos obtenidos correctamente.', ['items' => $items]);
    }

    public function estadisticas(): ResponseInterface
    {
        $filters = [];
        foreach (['id_ciclo', 'id_grado', 'id_grupo', 'id_periodo'] as $key) {
            $val = $this->request->getGet($key);
            if (SchoolValidator::isPositiveInt($val)) {
                $filters[$key] = (int) $val;
            }
        }

        $stats = $this->model->getEstadisticasAprobacion($filters);
        return $this->jsonSuccess('Estadísticas obtenidas correctamente.', $stats);
    }

    public function boletaPdf(): ResponseInterface
    {
        $idInscripcion = (int) ($this->request->getGet('id_inscripcion') ?? 0);
        if ($idInscripcion <= 0) {
            return $this->jsonError('Inscripción inválida.', 400);
        }

        $boleta = $this->model->getDatosBoleta($idInscripcion);
        if (!$boleta) {
            return $this->jsonError('No se encontró la inscripción solicitada.', 404);
        }

        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
            if (
                !$asignacion
                || (int) $boleta['alumno']['id_grupo'] !== (int) $asignacion['id_grupo']
                || (int) $boleta['alumno']['id_ciclo'] !== (int) $asignacion['id_ciclo']
            ) {
                return $this->jsonError('No tienes autorización para generar la boleta de un alumno ajeno a tu grupo.', 403);
            }
        }

        $pdf = self::buildBoletaPdf($boleta);
        $curp = preg_replace('/[^A-Z0-9]/', '', (string) $boleta['alumno']['curp']);
        $ciclo = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $boleta['alumno']['ciclo_nombre']);
        $filename = "boleta_{$curp}_{$ciclo}.pdf";
        $content = $pdf->Output('S', $filename);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($content);
    }

    public static function buildBoletaPdf(array $boleta): FPDF
    {
        $pdfText = static function (mixed $text): string {
            $str = (string) ($text ?? '');
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $str);
            return $converted !== false ? $converted : $str;
        };

        $alumno = $boleta['alumno'];
        $periodos = $boleta['periodos'];
        $materias = $boleta['materias'];

        $pdf = new FPDF('P', 'mm', 'Letter');
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();

        $pdf->SetFillColor(27, 57, 106);
        $pdf->Rect(15, 15, 186, 22, 'F');
        $pdf->SetFillColor(122, 28, 51);
        $pdf->Rect(15, 37, 186, 2.5, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetXY(15, 18);
        $pdf->Cell(186, 7, $pdfText('ESCUELA TELESECUNDARIA'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(186, 6, $pdfText('BOLETA OFICIAL DE EVALUACIÓN Y CALIFICACIONES'), 0, 1, 'C');

        $pdf->Ln(8);
        $pdf->SetTextColor(30, 41, 59);

        $pdf->SetFillColor(244, 246, 249);
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(28, 7, $pdfText('ALUMNO:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(88, 7, $pdfText($alumno['alumno_nombre']), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(22, 7, $pdfText('CURP:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(48, 7, $pdfText($alumno['curp']), 1, 1, 'L');

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(28, 7, $pdfText('GRADO:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(34, 7, $pdfText($alumno['grado_nombre']), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(22, 7, $pdfText('GRUPO:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(32, 7, $pdfText($alumno['grupo_nombre']), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(22, 7, $pdfText('CICLO:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(48, 7, $pdfText($alumno['ciclo_nombre']), 1, 1, 'L');

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(28, 7, $pdfText('DOCENTE:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $docenteNom = !empty($alumno['docente_nombre']) ? $alumno['docente_nombre'] : 'No asignado';
        $pdf->Cell(88, 7, $pdfText($docenteNom), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(22, 7, $pdfText('EMISIÓN:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(48, 7, date('d/m/Y'), 1, 1, 'L');

        $pdf->Ln(6);

        $numPeriodos = max(1, count($periodos));
        $wClave = 20;
        $wProm = 24;
        $wEstado = 24;
        $wPer = $numPeriodos <= 3 ? 18 : 14;
        $wMateria = 186 - ($wClave + $wProm + $wEstado + ($wPer * count($periodos)));

        $pdf->SetFillColor(27, 57, 106);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell($wClave, 8, $pdfText('CLAVE'), 1, 0, 'C', true);
        $pdf->Cell($wMateria, 8, $pdfText('MATERIA'), 1, 0, 'L', true);
        foreach ($periodos as $per) {
            $pdf->Cell($wPer, 8, $pdfText('P' . $per['numero_periodo']), 1, 0, 'C', true);
        }
        $pdf->Cell($wProm, 8, $pdfText('PROMEDIO'), 1, 0, 'C', true);
        $pdf->Cell($wEstado, 8, $pdfText('ESTADO'), 1, 1, 'C', true);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 8.5);
        $fill = false;

        foreach ($materias as $mat) {
            $pdf->SetFillColor(248, 250, 252);
            $pdf->Cell($wClave, 7, $pdfText($mat['clave']), 1, 0, 'C', $fill);
            $pdf->Cell($wMateria, 7, $pdfText($mat['nombre']), 1, 0, 'L', $fill);

            foreach ($periodos as $per) {
                $val = $mat['periodos'][(int) $per['id_periodo']] ?? null;
                $txt = $val !== null ? number_format((float) $val, 2) : '-';
                $pdf->Cell($wPer, 7, $txt, 1, 0, 'C', $fill);
            }

            $promTxt = $mat['promedio_final'] !== null ? number_format((float) $mat['promedio_final'], 2) : '-';
            $pdf->SetFont('Arial', 'B', 8.5);
            $pdf->Cell($wProm, 7, $promTxt, 1, 0, 'C', $fill);

            if ($mat['estado'] === 'REPROBADA') {
                $pdf->SetTextColor(185, 28, 28);
            } elseif ($mat['estado'] === 'APROBADA') {
                $pdf->SetTextColor(21, 128, 61);
            }
            $pdf->Cell($wEstado, 7, $pdfText($mat['estado']), 1, 1, 'C', $fill);

            $pdf->SetTextColor(30, 41, 59);
            $pdf->SetFont('Arial', '', 8.5);
            $fill = !$fill;
        }

        $pdf->Ln(6);

        $promGeneral = $boleta['promedio_general'] !== null
            ? number_format((float) $boleta['promedio_general'], 2)
            : 'N/A';

        $pdf->SetFillColor(244, 246, 249);
        $pdf->SetFont('Arial', 'B', 9.5);
        $pdf->Cell(46, 8, $pdfText('PROMEDIO GENERAL:'), 1, 0, 'L', true);
        $pdf->Cell(24, 8, $promGeneral, 1, 0, 'C');
        $pdf->Cell(42, 8, $pdfText('APROBADAS / REPR.:'), 1, 0, 'L', true);
        $pdf->Cell(24, 8, $boleta['materias_aprobadas'] . ' / ' . $boleta['materias_reprobadas'], 1, 0, 'C');
        $pdf->Cell(24, 8, $pdfText('RESULTADO:'), 1, 0, 'L', true);

        if ($boleta['resultado_final'] === 'APROBADO') {
            $pdf->SetTextColor(21, 128, 61);
        } elseif ($boleta['resultado_final'] === 'REPROBADO') {
            $pdf->SetTextColor(185, 28, 28);
        }
        $pdf->Cell(26, 8, $pdfText($boleta['resultado_final']), 1, 1, 'C');
        $pdf->SetTextColor(30, 41, 59);

        $pdf->Ln(16);

        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(60, 5, '______________________________', 0, 0, 'C');
        $pdf->Cell(66, 5, '______________________________', 0, 0, 'C');
        $pdf->Cell(60, 5, '______________________________', 0, 1, 'C');

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(60, 5, $pdfText('DIRECTOR DEL PLANTEL'), 0, 0, 'C');
        $pdf->Cell(66, 5, $pdfText('DOCENTE TITULAR'), 0, 0, 'C');
        $pdf->Cell(60, 5, $pdfText('PADRE O TUTOR'), 0, 1, 'C');

        return $pdf;
    }
}
