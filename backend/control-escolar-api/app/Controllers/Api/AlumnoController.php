<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\AlumnoModel;
use App\Models\DocenteModel;
use App\Models\GrupoModel;
use App\Models\InscripcionModel;
use CodeIgniter\HTTP\ResponseInterface;
use FPDF;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/**
 * Controlador REST de gestión de alumnos (RN-01, RN-02, RN-06).
 */
final class AlumnoController extends BaseApiController
{
    private AlumnoModel $model;
    private DocenteModel $docenteModel;
    private GrupoModel $grupoModel;
    private InscripcionModel $inscripcionModel;

    public function __construct()
    {
        $this->model = new AlumnoModel();
        $this->docenteModel = new DocenteModel();
        $this->grupoModel = new GrupoModel();
        $this->inscripcionModel = new InscripcionModel();
    }

    public function index(): ResponseInterface
    {
        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            if (!$idDocente) {
                return $this->jsonSuccess('Sin perfil docente vinculado.', ['items' => []]);
            }
            $items = $this->model->getByDocenteGrupoActivo($idDocente);
            return $this->jsonSuccess('Alumnos del grupo obtenidos correctamente.', ['items' => $items]);
        }

        $onlyActive = $this->request->getGet('activos') === '1';
        $items = $this->model->getAll($onlyActive);
        return $this->jsonSuccess('Alumnos obtenidos correctamente.', ['items' => $items]);
    }

    public function create(): ResponseInterface
    {
        $payload = $this->getPayload();
        $curp = strtoupper(trim((string) ($payload['curp'] ?? '')));
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = SchoolValidator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = SchoolValidator::cleanString($payload['apellido_materno'] ?? '');

        if (!SchoolValidator::isValidCurp($curp)) {
            return $this->jsonError('La CURP debe tener exactamente 18 caracteres y cumplir el formato oficial (RN-01).', 422);
        }

        if (!SchoolValidator::isOnlyLetters($nombre, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            return $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras (RN-02).', 422);
        }

        if ($this->model->existsCurp($curp)) {
            return $this->jsonError('Ya existe un alumno registrado con esa CURP (RN-01).', 409);
        }

        $idGrupo = (int) ($payload['id_grupo'] ?? 0);
        $grupo = null;
        $idCicloActivo = null;
        if ($idGrupo > 0) {
            $idCicloActivo = $this->requireCicloActivoId();
            if ($idCicloActivo === null) {
                return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
            }
            $grupo = $this->grupoModel->findById($idGrupo);
            if (!$grupo || (int) $grupo['activo'] !== 1) {
                return $this->jsonError('Selecciona un grupo activo válido para la inscripción directa.', 422);
            }
        }

        $id = $this->model->create($curp, $nombre, $apellidoPaterno, $apellidoMaterno);
        if ($grupo !== null && $idCicloActivo !== null) {
            $this->inscripcionModel->create($id, (int) $grupo['id_grupo'], $idCicloActivo, date('Y-m-d'), 'ACTIVA');
            return $this->jsonCreated(
                "Alumno registrado e inscrito directamente en {$grupo['grado_nombre']} \"{$grupo['nombre']}\".",
                ['id_alumno' => $id]
            );
        }

        return $this->jsonCreated('Alumno registrado correctamente.', ['id_alumno' => $id]);
    }

    public function update(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_alumno'] ?? 0);
        $curp = strtoupper(trim((string) ($payload['curp'] ?? '')));
        $nombre = SchoolValidator::cleanString($payload['nombre'] ?? '');
        $apellidoPaterno = SchoolValidator::cleanString($payload['apellido_paterno'] ?? '');
        $apellidoMaterno = SchoolValidator::cleanString($payload['apellido_materno'] ?? '');
        $activo = isset($payload['activo']) ? (int) (bool) $payload['activo'] : 1;

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El alumno especificado no existe.', 404);
        }

        if (!SchoolValidator::isValidCurp($curp)) {
            return $this->jsonError('La CURP debe tener exactamente 18 caracteres y cumplir el formato oficial (RN-01).', 422);
        }

        if (!SchoolValidator::isOnlyLetters($nombre, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoPaterno, 2, 80)
            || !SchoolValidator::isOnlyLetters($apellidoMaterno, 2, 80)
        ) {
            return $this->jsonError('Nombre y apellidos son obligatorios y deben contener únicamente letras.', 422);
        }

        if ($this->model->existsCurp($curp, $id)) {
            return $this->jsonError('Otro alumno ya se encuentra registrado con esa CURP (RN-01).', 409);
        }

        $this->model->update($id, $curp, $nombre, $apellidoPaterno, $apellidoMaterno, $activo);
        return $this->jsonSuccess('Información del alumno actualizada correctamente.');
    }

    public function delete(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_alumno'] ?? 0);

        if ($id <= 0 || !$this->model->findById($id)) {
            return $this->jsonError('El alumno especificado no existe.', 404);
        }

        if ($this->model->hasDependencies($id)) {
            return $this->jsonError('No se puede eliminar el alumno porque tiene inscripciones o incidencias asociadas.', 409);
        }

        $this->model->delete($id);
        return $this->jsonSuccess('Alumno eliminado correctamente.');
    }

    public function exportarExcel(): ResponseInterface
    {
        $ctx = $this->getDocenteGrupoExportData();
        if (isset($ctx['error'])) {
            return $this->jsonError($ctx['error'], 403);
        }

        $spreadsheet = self::buildListaAlumnosSpreadsheet(
            $ctx['asignacion'],
            $ctx['alumnos'],
            $ctx['docente_nombre']
        );

        $grupoTag = preg_replace('/[^A-Za-z0-9]/', '', $ctx['asignacion']['numero_grado'] . $ctx['asignacion']['grupo_nombre']);
        $filename = "lista_alumnos_{$grupoTag}_" . date('Ymd_His') . '.xlsx';

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($content);
    }

    public function exportarPdf(): ResponseInterface
    {
        $ctx = $this->getDocenteGrupoExportData();
        if (isset($ctx['error'])) {
            return $this->jsonError($ctx['error'], 403);
        }

        $pdf = self::buildListaAlumnosPdf(
            $ctx['asignacion'],
            $ctx['alumnos'],
            $ctx['docente_nombre']
        );

        $grupoTag = preg_replace('/[^A-Za-z0-9]/', '', $ctx['asignacion']['numero_grado'] . $ctx['asignacion']['grupo_nombre']);
        $filename = "lista_alumnos_{$grupoTag}_" . date('Ymd') . '.pdf';
        $content = $pdf->Output('S', $filename);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($content);
    }

    public function plantillaExcel(): ResponseInterface
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Plantilla_Alumnos');

        $headers = ['CURP', 'NOMBRE', 'APELLIDO_PATERNO', 'APELLIDO_MATERNO', 'GRADO', 'GRUPO'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:F1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1B396A');

        $sheet->fromArray([
            'GALJ140315HDFRRL09',
            'Juan Carlos',
            'Garcia',
            'Lopez',
            '1',
            'A',
        ], null, 'A2');

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="plantilla_alumnos_ingreso.xlsx"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($content);
    }

    public function importarExcel(): ResponseInterface
    {
        $file = $this->request->getFile('archivo');
        $check = SchoolValidator::validateExcelUpload($file);
        if (!$check['valid']) {
            return $this->jsonError((string) $check['error'], 422);
        }

        $idCiclo = $this->requireCicloActivoId();
        if ($idCiclo === null) {
            return $this->jsonError('No hay un ciclo escolar activo. La Dirección debe activar un ciclo escolar antes de registrar datos.', 422);
        }

        $idGrupoDefaultRaw = $this->request->getPost('id_grupo_default');
        $idGrupoDefault = SchoolValidator::isPositiveInt($idGrupoDefaultRaw) ? (int) $idGrupoDefaultRaw : 0;
        $grupoDefault = null;
        if ($idGrupoDefault > 0) {
            $grupoDefault = $this->grupoModel->findById($idGrupoDefault);
            if (!$grupoDefault || (int) $grupoDefault['activo'] !== 1) {
                return $this->jsonError('El grupo predeterminado seleccionado no es válido o está inactivo.', 422);
            }
        }

        $tmpPath = $file->getTempName();
        $ext = strtolower($file->getClientExtension());
        $readerType = $ext === 'xls' ? 'Xls' : 'Xlsx';

        try {
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($tmpPath);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (Throwable $e) {
            log_message('error', '[AlumnosExcelImport] ' . $e->getMessage());
            return $this->jsonError('No fue posible leer el archivo Excel. Verifica que no esté dañado.', 422);
        }

        $nuevos = 0;
        $reutilizados = 0;
        $inscritos = 0;
        $yaInscritos = 0;
        $errores = [];
        $fechaHoy = date('Y-m-d');

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }
            $numFila = $index + 1;

            $curp = strtoupper(trim((string) ($row[0] ?? '')));
            $nombre = SchoolValidator::cleanString($row[1] ?? '');
            $paterno = SchoolValidator::cleanString($row[2] ?? '');
            $materno = SchoolValidator::cleanString($row[3] ?? '');
            $gradoRaw = trim((string) ($row[4] ?? ''));
            $grupoRaw = trim(str_replace(['"', "'"], '', (string) ($row[5] ?? '')));

            if ($curp === '' && $nombre === '' && $paterno === '' && $materno === '') {
                continue;
            }

            if (!SchoolValidator::isValidCurp($curp)) {
                $errores[] = "Fila {$numFila}: CURP inválida ({$curp}).";
                continue;
            }

            if (!SchoolValidator::isOnlyLetters($nombre, 2, 80)
                || !SchoolValidator::isOnlyLetters($paterno, 2, 80)
                || !SchoolValidator::isOnlyLetters($materno, 2, 80)
            ) {
                $errores[] = "Fila {$numFila} ({$curp}): Nombre y apellidos deben contener solo letras.";
                continue;
            }

            $grupoDestino = null;
            if ($gradoRaw !== '' || $grupoRaw !== '') {
                $numGrado = 0;
                if (preg_match('/([1-6])/', $gradoRaw, $mGrado)) {
                    $numGrado = (int) $mGrado[1];
                }
                if ($numGrado <= 0 || $grupoRaw === '') {
                    $errores[] = "Fila {$numFila} ({$curp}): Especifica tanto GRADO (ej. 1, 2, 3) como GRUPO (ej. A, B).";
                    continue;
                }
                $grupoDestino = $this->grupoModel->findByNumeroGradoYNombre($numGrado, $grupoRaw);
                if (!$grupoDestino) {
                    $errores[] = "Fila {$numFila} ({$curp}): No existe el grupo activo {$numGrado}° \"{$grupoRaw}\".";
                    continue;
                }
            } elseif ($grupoDefault !== null) {
                $grupoDestino = $grupoDefault;
            }

            $existente = $this->model->findByCurp($curp);
            if ($existente) {
                $idAlumno = (int) $existente['id_alumno'];
                $this->model->activarSiInactivo($idAlumno);
                $reutilizados++;
            } else {
                $idAlumno = $this->model->create($curp, $nombre, $paterno, $materno);
                $nuevos++;
            }

            if ($grupoDestino !== null) {
                if ($this->inscripcionModel->alumnoInscritoEnCiclo($idAlumno, $idCiclo)) {
                    $yaInscritos++;
                } else {
                    $this->inscripcionModel->create($idAlumno, (int) $grupoDestino['id_grupo'], $idCiclo, $fechaHoy, 'ACTIVA');
                    $inscritos++;
                }
            }
        }

        $msg = "Importación completada: {$nuevos} alumno(s) nuevo(s), {$reutilizados} existente(s) reutilizado(s) sin duplicar, {$inscritos} inscrito(s) al ciclo activo";
        if ($yaInscritos > 0) {
            $msg .= ", {$yaInscritos} ya inscrito(s)";
        }
        if ($errores !== []) {
            $msg .= ', ' . count($errores) . ' fila(s) con observaciones';
        }
        $msg .= '.';

        return $this->jsonSuccess($msg, [
            'nuevos'       => $nuevos,
            'reutilizados' => $reutilizados,
            'inscritos'    => $inscritos,
            'ya_inscritos' => $yaInscritos,
            'errores'      => $errores,
        ]);
    }

    private function getDocenteGrupoExportData(): array
    {
        $idDocente = $this->currentIdDocente();
        if (!$idDocente) {
            return ['error' => 'Tu cuenta no tiene un perfil docente vinculado.'];
        }

        $asignacion = $this->docenteModel->getAsignacionActivaByDocente($idDocente);
        if (!$asignacion) {
            return ['error' => 'No tienes un grupo titular asignado en el ciclo escolar activo.'];
        }

        $alumnos = $this->model->getByDocenteGrupoActivo($idDocente);
        $user = $this->currentUser();
        $docenteNombre = (string) ($user['docente_nombre'] ?? $user['nombre_completo'] ?? 'Docente Titular');

        return [
            'asignacion'     => $asignacion,
            'alumnos'        => $alumnos,
            'docente_nombre' => $docenteNombre,
        ];
    }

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
