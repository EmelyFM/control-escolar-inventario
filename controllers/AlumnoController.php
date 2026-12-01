<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Controlador de gestión de alumnos (RN-01, RN-02, RN-06).
 */
final class AlumnoController extends Controller
{
    private AlumnoModel $model;
    private DocenteModel $docenteModel;

    public function __construct()
    {
        $this->model = new AlumnoModel();
        $this->docenteModel = new DocenteModel();
    }

    public function index(): void
    {
        $this->requireRole('ADMIN');

        $this->render('alumnos/index', [
            'pageTitle'   => 'Gestión de Alumnos',
            'activeRoute' => 'alumnos/index',
            'pageScripts' => ['public/js/modules/alumnos.js'],
        ]);
    }

    public function miGrupo(): void
    {
        $this->requireRole('DOCENTE');

        $idDocente = Auth::idDocente();
        $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;

        $this->render('alumnos/mi_grupo', [
            'pageTitle'   => 'Mi Lista de Alumnos',
            'activeRoute' => 'alumnos/mi-grupo',
            'asignacion'  => $asignacion,
            'pageScripts' => ['public/js/modules/alumnos.js'],
        ]);
    }

    public function list(): void
    {
        $this->requireMethod('GET');
        $this->requireRole(['ADMIN', 'DOCENTE']);

        if (Auth::isDocente()) {
            $idDocente = Auth::idDocente();
            if (!$idDocente) {
                $this->jsonSuccess('Sin perfil docente vinculado.', ['items' => []]);
            }
            $items = $this->model->getByDocenteGrupoActivo($idDocente);
            $this->jsonSuccess('Alumnos del grupo obtenidos correctamente.', ['items' => $items]);
        }

        $onlyActive = isset($_GET['activos']) && $_GET['activos'] === '1';
        $items = $this->model->getAll($onlyActive);
        $this->jsonSuccess('Alumnos obtenidos correctamente.', ['items' => $items]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        // RN-02: Solo CURP, nombre y apellidos
        $payload = $this->getPayload();
        $curp = strtoupper(trim((string) ($payload['curp'] ?? '')));
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = Validator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = Validator::cleanString($payload['apellido_materno'] ?? '');

        if (!Validator::isValidCurp($curp)) {
            $this->jsonError('La CURP debe tener exactamente 18 caracteres y cumplir el formato oficial (RN-01).', 422);
        }

        if (!Validator::isOnlyLetters($nombre, 2, 80)
            || !Validator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !Validator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras (RN-02).', 422);
        }

        if ($this->model->existsCurp($curp)) {
            $this->jsonError('Ya existe un alumno registrado con esa CURP (RN-01).', 409);
        }

        $id = $this->model->create($curp, $nombre, $apellidoPaterno, $apellidoMaterno);
        $this->jsonSuccess('Alumno registrado correctamente.', ['id_alumno' => $id], 201);
    }

    public function update(): void
    {
        $this->requireMethod(['PUT', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_alumno'] ?? 0);
        $curp = strtoupper(trim((string) ($payload['curp'] ?? '')));
        $nombre = Validator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = Validator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = Validator::cleanString($payload['apellido_materno'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El alumno especificado no existe.', 404);
        }

        if (!Validator::isValidCurp($curp)) {
            $this->jsonError('La CURP debe tener exactamente 18 caracteres y cumplir el formato oficial (RN-01).', 422);
        }

        if (!Validator::isOnlyLetters($nombre, 2, 80)
            || !Validator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !Validator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras.', 422);
        }

        if ($this->model->existsCurp($curp, $id)) {
            $this->jsonError('Otro alumno ya se encuentra registrado con esa CURP (RN-01).', 409);
        }

        $this->model->update($id, $curp, $nombre, $apellidoPaterno, $apellidoMaterno, $activo);
        $this->jsonSuccess('Información del alumno actualizada correctamente.');
    }

    public function delete(): void
    {
        $this->requireMethod(['DELETE', 'POST']);
        $this->requireRole('ADMIN');
        $this->verifyCsrf();

        $payload = $this->getPayload();
        $id = (int) ($payload['id_alumno'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            $this->jsonError('El alumno especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            $this->jsonError('No se puede eliminar el alumno porque tiene inscripciones o incidencias asociadas.', 409);
        }

        $this->model->delete($id);
        $this->jsonSuccess('Alumno eliminado correctamente.');
    }

    /**
     * Obtiene y valida la asignación activa del docente junto con su lista de alumnos.
     *
     * @return array{asignacion: array, alumnos: array, docente_nombre: string}
     */
    private function getDocenteGrupoExportData(): array
    {
        $idDocente = Auth::idDocente();
        if (!$idDocente) {
            if (Response::isAjaxRequest()) {
                $this->jsonError('Tu cuenta no tiene un perfil docente vinculado.', 403);
            }
            http_response_code(403);
            exit('Tu cuenta no tiene un perfil docente vinculado.');
        }

        $asignacion = $this->docenteModel->getAsignacionActivaByDocente($idDocente);
        if (!$asignacion) {
            if (Response::isAjaxRequest()) {
                $this->jsonError('No tienes un grupo titular asignado en el ciclo escolar activo.', 403);
            }
            http_response_code(403);
            exit('No tienes un grupo titular asignado en el ciclo escolar activo.');
        }

        $alumnos = $this->model->getByDocenteGrupoActivo($idDocente);
        $user = Auth::user();
        $docenteNombre = (string) ($user['docente_nombre'] ?? $user['nombre_completo'] ?? 'Docente Titular');

        return [
            'asignacion'     => $asignacion,
            'alumnos'        => $alumnos,
            'docente_nombre' => $docenteNombre,
        ];
    }

    /**
     * Exporta en Excel (.xlsx) la lista de alumnos del grupo titular del docente.
     */
    public function exportarExcel(): void
    {
        $this->requireMethod('GET');
        $this->requireRole('DOCENTE');

        $ctx = $this->getDocenteGrupoExportData();
        $spreadsheet = self::buildListaAlumnosSpreadsheet(
            $ctx['asignacion'],
            $ctx['alumnos'],
            $ctx['docente_nombre']
        );

        if (ob_get_length()) {
            ob_end_clean();
        }

        $grupoTag = preg_replace('/[^A-Za-z0-9]/', '', $ctx['asignacion']['numero_grado'] . $ctx['asignacion']['grupo_nombre']);
        $filename = "lista_alumnos_{$grupoTag}_" . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Exporta en PDF (FPDF) la lista de alumnos del grupo titular del docente.
     */
    public function exportarPdf(): void
    {
        $this->requireMethod('GET');
        $this->requireRole('DOCENTE');

        $ctx = $this->getDocenteGrupoExportData();
        $pdf = self::buildListaAlumnosPdf(
            $ctx['asignacion'],
            $ctx['alumnos'],
            $ctx['docente_nombre']
        );

        if (ob_get_length()) {
            ob_end_clean();
        }

        $grupoTag = preg_replace('/[^A-Za-z0-9]/', '', $ctx['asignacion']['numero_grado'] . $ctx['asignacion']['grupo_nombre']);
        $filename = "lista_alumnos_{$grupoTag}_" . date('Ymd') . '.pdf';

        $pdf->Output('I', $filename);
        exit;
    }

    /**
     * Construye el libro Excel de la lista de alumnos del grupo.
     */
    public static function buildListaAlumnosSpreadsheet(array $asignacion, array $alumnos, string $docenteNombre): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Lista_Alumnos');

        $sheet->setCellValue('A1', 'ESCUELA TELESECUNDARIA - LISTA DE ALUMNOS');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $infoGrupo = sprintf(
            'Grupo: %s "%s" | Ciclo: %s | Docente: %s | Fecha: %s',
            $asignacion['grado_nombre'],
            $asignacion['grupo_nombre'],
            $asignacion['ciclo_nombre'],
            $docenteNombre,
            date('d/m/Y')
        );
        $sheet->setCellValue('A2', $infoGrupo);
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = ['N°', 'CURP', 'Apellido Paterno', 'Apellido Materno', 'Nombre(s)', 'Fecha Inscripción', 'Estado'];
        $sheet->fromArray($headers, null, 'A4');

        $headerStyle = $sheet->getStyle('A4:G4');
        $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1B396A');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowNum = 5;
        foreach ($alumnos as $idx => $al) {
            $sheet->fromArray([
                $idx + 1,
                $al['curp'],
                $al['apellido_paterno'],
                $al['apellido_materno'],
                $al['nombre'],
                $al['fecha_inscripcion'],
                $al['estado_inscripcion'],
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        $lastRow = max(4, $rowNum - 1);
        $sheet->getStyle("A4:G{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Construye el documento FPDF de la lista de alumnos del grupo.
     */
    public static function buildListaAlumnosPdf(array $asignacion, array $alumnos, string $docenteNombre): FPDF
    {
        $pdfText = static function (mixed $text): string {
            $str = (string) ($text ?? '');
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $str);
            return $converted !== false ? $converted : $str;
        };

        $pdf = new FPDF('P', 'mm', 'Letter');
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();

        // Encabezado institucional
        $pdf->SetFillColor(27, 57, 106);
        $pdf->Rect(15, 15, 186, 20, 'F');
        $pdf->SetFillColor(122, 28, 51);
        $pdf->Rect(15, 35, 186, 2.5, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetXY(15, 18);
        $pdf->Cell(186, 6, $pdfText('ESCUELA TELESECUNDARIA'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(186, 6, $pdfText('LISTA OFICIAL DE ALUMNOS DEL GRUPO'), 0, 1, 'C');

        $pdf->Ln(7);
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFillColor(244, 246, 249);
        $pdf->SetDrawColor(203, 213, 225);

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(26, 7, $pdfText('GRUPO:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(66, 7, $pdfText($asignacion['grado_nombre'] . ' "' . $asignacion['grupo_nombre'] . '"'), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(28, 7, $pdfText('CICLO ESCOLAR:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(66, 7, $pdfText($asignacion['ciclo_nombre']), 1, 1, 'L');

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(26, 7, $pdfText('DOCENTE:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(102, 7, $pdfText($docenteNombre), 1, 0, 'L');
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(28, 7, $pdfText('TOTAL ALUMNOS:'), 1, 0, 'L', true);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(30, 7, (string) count($alumnos), 1, 1, 'C');

        $pdf->Ln(5);

        // Encabezado de tabla
        $pdf->SetFillColor(27, 57, 106);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell(10, 8, $pdfText('N°'), 1, 0, 'C', true);
        $pdf->Cell(40, 8, $pdfText('CURP'), 1, 0, 'C', true);
        $pdf->Cell(88, 8, $pdfText('NOMBRE DEL ALUMNO'), 1, 0, 'L', true);
        $pdf->Cell(26, 8, $pdfText('INSCRIPCIÓN'), 1, 0, 'C', true);
        $pdf->Cell(22, 8, $pdfText('ESTADO'), 1, 1, 'C', true);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('Arial', '', 8.5);
        $fill = false;

        if ($alumnos === []) {
            $pdf->Cell(186, 8, $pdfText('No hay alumnos inscritos activamente en este grupo.'), 1, 1, 'C');
        } else {
            foreach ($alumnos as $idx => $al) {
                $pdf->SetFillColor(248, 250, 252);
                $pdf->Cell(10, 7, (string) ($idx + 1), 1, 0, 'C', $fill);
                $pdf->Cell(40, 7, $pdfText($al['curp']), 1, 0, 'C', $fill);
                $pdf->Cell(88, 7, $pdfText($al['nombre_ordenado']), 1, 0, 'L', $fill);
                $pdf->Cell(26, 7, $pdfText($al['fecha_inscripcion']), 1, 0, 'C', $fill);
                $pdf->Cell(22, 7, $pdfText($al['estado_inscripcion']), 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        }

        $pdf->Ln(14);
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(186, 5, '________________________________________', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(186, 5, $pdfText('DOCENTE TITULAR: ' . $docenteNombre), 0, 1, 'C');

        return $pdf;
    }
}
