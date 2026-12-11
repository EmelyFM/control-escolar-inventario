<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Libraries\SchoolValidator;
use App\Models\AsistenciaModel;
use App\Models\DocenteModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/**
 * Controlador REST de pase de lista diario, consulta, justificación y Excel (RF-05, RF-06, RN-07, RN-08).
 */
final class AsistenciaController extends BaseApiController
{
    private AsistenciaModel $model;
    private DocenteModel $docenteModel;

    public function __construct()
    {
        $this->model = new AsistenciaModel();
        $this->docenteModel = new DocenteModel();
    }

    public function hoy(): ResponseInterface
    {
        $idDocente = $this->currentIdDocente();
        if (!$idDocente) {
            return $this->jsonError('Tu cuenta no tiene un perfil docente vinculado.', 403);
        }

        $asignacion = $this->docenteModel->getAsignacionActivaByDocente($idDocente);
        if (!$asignacion) {
            return $this->jsonSuccess('Sin grupo titular asignado en el ciclo activo.', [
                'fecha_servidor' => date('Y-m-d'),
                'asignacion'     => null,
                'bloqueada'      => true,
                'alumnos'        => [],
            ]);
        }

        $hoy = date('Y-m-d');
        $idGrupo = (int) $asignacion['id_grupo'];
        $idCiclo = (int) $asignacion['id_ciclo'];

        $bloqueada = $this->model->grupoTieneListaEnFecha($idGrupo, $idCiclo, $hoy);
        $alumnos = $this->model->getListaGrupoConEstadoFecha($idGrupo, $idCiclo, $hoy);

        return $this->jsonSuccess('Lista diaria cargada correctamente.', [
            'fecha_servidor' => $hoy,
            'asignacion'     => $asignacion,
            'bloqueada'      => $bloqueada,
            'alumnos'        => $alumnos,
        ]);
    }

    public function guardarPaseLista(): ResponseInterface
    {
        $idDocente = $this->currentIdDocente();
        if (!$idDocente) {
            return $this->jsonError('Tu cuenta no tiene un perfil docente vinculado.', 403);
        }

        $asignacion = $this->docenteModel->getAsignacionActivaByDocente($idDocente);
        if (!$asignacion) {
            return $this->jsonError('No tienes un grupo titular asignado en el ciclo escolar activo.', 403);
        }

        $payload = $this->getPayload();
        $hoy = date('Y-m-d');

        if (!empty($payload['fecha']) && trim((string) $payload['fecha']) !== $hoy) {
            return $this->jsonError('Solo está permitido registrar asistencia durante la fecha actual del servidor (' . $hoy . ').', 403);
        }

        $idGrupo = (int) $asignacion['id_grupo'];
        $idCiclo = (int) $asignacion['id_ciclo'];

        if ($this->model->grupoTieneListaEnFecha($idGrupo, $idCiclo, $hoy)) {
            return $this->jsonError('La lista de asistencia de hoy ya fue guardada y se encuentra bloqueada (RN-07).', 409);
        }

        $registros = $payload['registros'] ?? null;
        if (!is_array($registros) || $registros === []) {
            return $this->jsonError('No se recibieron registros de asistencia para guardar.', 422);
        }

        $inscripcionesValidas = $this->model->getInscripcionesActivasIdsPorGrupo($idGrupo, $idCiclo);
        if ($inscripcionesValidas === []) {
            return $this->jsonError('No existen alumnos inscritos activamente en tu grupo.', 422);
        }

        $estadosPermitidos = ['ASISTENCIA', 'FALTA', 'RETARDO'];
        $limpios = [];
        $vistos = [];

        foreach ($registros as $item) {
            $idInsc = (int) ($item['id_inscripcion'] ?? 0);
            $estado = strtoupper(trim((string) ($item['estado'] ?? '')));

            if (!in_array($idInsc, $inscripcionesValidas, true)) {
                return $this->jsonError('Se detectó una inscripción que no pertenece a tu grupo activo.', 403);
            }
            if (isset($vistos[$idInsc])) {
                return $this->jsonError('Se recibieron registros duplicados en el pase de lista.', 422);
            }
            if (!in_array($estado, $estadosPermitidos, true)) {
                return $this->jsonError('Estado de asistencia inválido. Solo se permite ASISTENCIA, FALTA o RETARDO.', 422);
            }

            $vistos[$idInsc] = true;
            $limpios[] = [
                'id_inscripcion' => $idInsc,
                'estado'         => $estado,
            ];
        }

        if (count($limpios) !== count($inscripcionesValidas)) {
            return $this->jsonError('Debes registrar la asistencia de todos los alumnos activos de tu grupo.', 422);
        }

        $res = $this->model->registrarPaseLista($idDocente, $hoy, $limpios);
        $msg = 'Pase de lista guardado y bloqueado correctamente.';
        if ($res['convertidos_falta'] > 0) {
            $msg .= " ({$res['convertidos_falta']} alumno(s) acumularon 3 retardos y se registró FALTA automática en el día).";
        }
        return $this->jsonCreated($msg, [
            'fecha'             => $hoy,
            'guardados'         => $res['guardados'],
            'convertidos_falta' => $res['convertidos_falta'],
        ]);
    }

    public function index(): ResponseInterface
    {
        $filters = $this->extractFiltersFromRequest();
        $items = $this->model->getAsistenciasFiltradas($filters);
        $resumen = $this->model->getResumenAsistencias($filters);

        return $this->jsonSuccess('Asistencias obtenidas correctamente.', [
            'items'   => $items,
            'resumen' => $resumen,
        ]);
    }

    public function justificar(int $id = 0): ResponseInterface
    {
        $payload = $this->getPayload();
        $id = $id > 0 ? $id : (int) ($payload['id_asistencia'] ?? 0);
        $motivo = SchoolValidator::cleanString($payload['motivo_justificacion'] ?? '');

        $registro = $id > 0 ? $this->model->findById($id) : null;
        if (!$registro) {
            return $this->jsonError('El registro de asistencia especificado no existe.', 404);
        }

        if (!in_array($registro['estado'], ['FALTA', 'RETARDO'], true)) {
            return $this->jsonError('Únicamente se pueden justificar registros con estado FALTA o RETARDO.', 409);
        }

        if (!SchoolValidator::isValidDescriptiveText($motivo, 5, 255)) {
            return $this->jsonError('Ingresa un motivo de justificación descriptivo con letras (entre 5 y 255 caracteres).', 422);
        }

        $ok = $this->model->justificarFalta($id, $motivo, (int) $this->currentIdUsuario());
        if (!$ok) {
            return $this->jsonError('No fue posible justificar la falta.', 409);
        }

        return $this->jsonSuccess('Inasistencia justificada correctamente.');
    }

    public function exportarExcel(): ResponseInterface
    {
        $filters = $this->extractFiltersFromRequest();
        $items = $this->model->getAsistenciasFiltradas($filters);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Asistencias');

        $sheet->setCellValue('A1', 'TELESECUNDARIA - REPORTE DE ASISTENCIAS');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Generado el: ' . date('d/m/Y H:i'));
        $sheet->mergeCells('A2:K2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = [
            'Fecha', 'CURP', 'Alumno', 'Grado', 'Grupo', 'Ciclo Escolar',
            'Estado', 'Docente que registró', 'Motivo Justificación',
            'Justificada Por', 'Fecha Justificación',
        ];
        $sheet->fromArray($headers, null, 'A4');

        $headerStyle = $sheet->getStyle('A4:K4');
        $headerStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1B396A');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowNum = 5;
        foreach ($items as $item) {
            $sheet->fromArray([
                $item['fecha'],
                $item['curp'],
                $item['alumno_nombre'],
                $item['grado_nombre'],
                $item['grupo_nombre'],
                $item['ciclo_nombre'],
                $item['estado'],
                $item['docente_nombre'],
                $item['motivo_justificacion'] ?? '',
                $item['justificada_por_nombre'] ?? '',
                $item['fecha_justificacion'] ?? '',
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        $lastRow = max(4, $rowNum - 1);
        $sheet->getStyle("A4:K{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'asistencias_' . date('Ymd_His') . '.xlsx';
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

    public function plantillaExcel(): ResponseInterface
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Plantilla_Asistencias');

        $headers = ['CURP', 'FECHA', 'ESTADO', 'MOTIVO_JUSTIFICACION'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1B396A');

        $sheet->fromArray([
            'GALJ140315HDFRRL01',
            date('Y-m-d'),
            'ASISTENCIA',
            '',
        ], null, 'A2');

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        ob_start();
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="plantilla_asistencias.xlsx"')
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

        $tmpPath = $file->getTempName();
        $ext = strtolower($file->getClientExtension());
        $readerType = $ext === 'xls' ? 'Xls' : 'Xlsx';

        try {
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($tmpPath);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (Throwable $e) {
            log_message('error', '[ExcelImport] ' . $e->getMessage());
            return $this->jsonError('No fue posible leer el archivo Excel. Verifica que no esté dañado.', 422);
        }

        if (count($rows) < 2) {
            return $this->jsonError('El archivo Excel no contiene filas de datos después del encabezado.', 422);
        }

        $insertados = 0;
        $omitidos = 0;
        $errores = [];
        $estadosPermitidos = ['ASISTENCIA', 'FALTA', 'RETARDO', 'JUSTIFICADA'];

        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }
            $numFila = $index + 1;

            $curpRaw = strtoupper(trim((string) ($row[0] ?? '')));
            $fechaRaw = $row[1] ?? '';
            $estadoRaw = strtoupper(trim((string) ($row[2] ?? '')));
            $motivoRaw = SchoolValidator::cleanString($row[3] ?? '');

            if ($curpRaw === '' && trim((string) $fechaRaw) === '' && $estadoRaw === '') {
                continue;
            }

            if (!SchoolValidator::isValidCurp($curpRaw)) {
                $errores[] = "Fila {$numFila}: CURP inválida ({$curpRaw}).";
                continue;
            }

            $fecha = $this->parseExcelDateValue($fechaRaw);
            if ($fecha === null) {
                $errores[] = "Fila {$numFila}: Fecha inválida ({$fechaRaw}). Usa formato YYYY-MM-DD.";
                continue;
            }

            if (!in_array($estadoRaw, $estadosPermitidos, true)) {
                $errores[] = "Fila {$numFila}: Estado inválido ({$estadoRaw}).";
                continue;
            }

            $insc = $this->model->findInscripcionYDocentePorCurp($curpRaw, $idCiclo);
            if (!$insc) {
                $errores[] = "Fila {$numFila}: El alumno {$curpRaw} no tiene inscripción activa en el ciclo seleccionado.";
                continue;
            }

            if (empty($insc['id_docente'])) {
                $errores[] = "Fila {$numFila}: El grupo del alumno {$curpRaw} no tiene un docente titular asignado.";
                continue;
            }

            $idInscripcion = (int) $insc['id_inscripcion'];
            if ($this->model->existeRegistro($idInscripcion, $fecha)) {
                $omitidos++;
                continue;
            }

            $motivo = null;
            $justificadaPor = null;
            if ($estadoRaw === 'JUSTIFICADA') {
                $motivo = $motivoRaw !== '' ? mb_substr($motivoRaw, 0, 255) : 'Justificada mediante importación Excel';
                $justificadaPor = $this->currentIdUsuario();
            }

            $this->model->insertarIndividual(
                $idInscripcion,
                (int) $insc['id_docente'],
                $fecha,
                $estadoRaw,
                $motivo,
                $justificadaPor
            );
            $insertados++;
        }

        return $this->jsonSuccess(
            "Importación finalizada: {$insertados} insertado(s), {$omitidos} omitido(s) por duplicado, " . count($errores) . ' error(es).',
            [
                'insertados' => $insertados,
                'omitidos'   => $omitidos,
                'errores'    => $errores,
            ]
        );
    }

    private function extractFiltersFromRequest(): array
    {
        $filters = [];

        foreach (['id_ciclo', 'id_grupo', 'id_alumno'] as $key) {
            $val = $this->request->getGet($key);
            if (SchoolValidator::isPositiveInt($val)) {
                $filters[$key] = (int) $val;
            }
        }

        $fecha = $this->request->getGet('fecha');
        if ($fecha !== null && SchoolValidator::isValidDate((string) $fecha)) {
            $filters['fecha'] = trim((string) $fecha);
        }

        $mes = trim((string) ($this->request->getGet('mes') ?? ''));
        if ($mes !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            $filters['mes'] = $mes;
        }

        $estado = strtoupper(trim((string) ($this->request->getGet('estado') ?? '')));
        if (in_array($estado, ['ASISTENCIA', 'FALTA', 'RETARDO', 'JUSTIFICADA'], true)) {
            $filters['estado'] = $estado;
        }

        if ($this->isDocente()) {
            $idDocente = $this->currentIdDocente();
            $asignacion = $idDocente ? $this->docenteModel->getAsignacionActivaByDocente($idDocente) : null;
            if (!$asignacion) {
                $filters['docente_grupo_id'] = -1;
                $filters['docente_ciclo_id'] = -1;
            } else {
                unset($filters['id_grupo'], $filters['id_ciclo']);
                $filters['docente_grupo_id'] = (int) $asignacion['id_grupo'];
                $filters['docente_ciclo_id'] = (int) $asignacion['id_ciclo'];
            }
        }

        return $filters;
    }

    private function parseExcelDateValue(mixed $raw): ?string
    {
        if (is_numeric($raw) && (float) $raw > 0) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (Throwable $e) {
                return null;
            }
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }
        if (SchoolValidator::isValidDate($text, 'Y-m-d')) {
            return $text;
        }
        if (SchoolValidator::isValidDate($text, 'd/m/Y')) {
            $dt = DateTimeImmutable::createFromFormat('d/m/Y', $text);
            return $dt ? $dt->format('Y-m-d') : null;
        }

        return null;
    }
}
