<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('api/v1', ['namespace' => 'App\Controllers\Api'], static function (RouteCollection $routes): void {
    // Preflight CORS global
    $routes->options('(:any)', static fn () => service('response')->setStatusCode(204));

    // Salud de la API y BD
    $routes->get('health', static function () {
        $db = \Config\Database::connect();
        $row = $db->query('SELECT 1 AS ok')->getRowArray();
        return service('response')->setJSON([
            'success' => true,
            'message' => 'API Sistema Control Escolar operativa.',
            'data'    => ['db' => ((int) ($row['ok'] ?? 0)) === 1],
        ]);
    });

    // Autenticación pública / refresh cookie
    $routes->post('auth/login', 'AuthController::login');
    $routes->post('auth/refresh', 'AuthController::refresh');
    $routes->post('auth/logout', 'AuthController::logout');

    // Endpoints protegidos por JWT
    $routes->group('', ['filter' => 'jwtauth'], static function (RouteCollection $routes): void {
        // Perfil y Dashboard
        $routes->get('auth/me', 'AuthController::me');
        $routes->get('dashboard/resumen', 'DashboardController::resumen');

        // Catálogos (lectura para ambos roles, escritura exclusiva ADMIN)
        $routes->get('grados', 'GradoController::index');
        $routes->post('grados', 'GradoController::create', ['filter' => 'role:ADMIN']);
        $routes->put('grados/(:num)', 'GradoController::update/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('grados/(:num)', 'GradoController::delete/$1', ['filter' => 'role:ADMIN']);

        $routes->get('grupos', 'GrupoController::index');
        $routes->post('grupos', 'GrupoController::create', ['filter' => 'role:ADMIN']);
        $routes->put('grupos/(:num)', 'GrupoController::update/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('grupos/(:num)', 'GrupoController::delete/$1', ['filter' => 'role:ADMIN']);

        $routes->get('materias', 'MateriaController::index');
        $routes->post('materias', 'MateriaController::create', ['filter' => 'role:ADMIN']);
        $routes->put('materias/(:num)', 'MateriaController::update/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('materias/(:num)', 'MateriaController::delete/$1', ['filter' => 'role:ADMIN']);

        $routes->get('ciclos', 'CicloEscolarController::index');
        $routes->post('ciclos', 'CicloEscolarController::create', ['filter' => 'role:ADMIN']);
        $routes->put('ciclos/(:num)', 'CicloEscolarController::update/$1', ['filter' => 'role:ADMIN']);
        $routes->post('ciclos/(:num)/activar', 'CicloEscolarController::activar/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('ciclos/(:num)', 'CicloEscolarController::delete/$1', ['filter' => 'role:ADMIN']);

        // Alumnos
        $routes->get('alumnos', 'AlumnoController::index');
        $routes->post('alumnos', 'AlumnoController::create', ['filter' => 'role:ADMIN']);
        $routes->put('alumnos/(:num)', 'AlumnoController::update/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('alumnos/(:num)', 'AlumnoController::delete/$1', ['filter' => 'role:ADMIN']);
        $routes->get('alumnos/exportar-excel', 'AlumnoController::exportarExcel', ['filter' => 'role:DOCENTE']);
        $routes->get('alumnos/exportar-pdf', 'AlumnoController::exportarPdf', ['filter' => 'role:DOCENTE']);
        $routes->get('alumnos/plantilla-excel', 'AlumnoController::plantillaExcel', ['filter' => 'role:ADMIN']);
        $routes->post('alumnos/importar-excel', 'AlumnoController::importarExcel', ['filter' => 'role:ADMIN']);

        // Docentes y Asignaciones (exclusivo ADMIN)
        $routes->group('docentes', ['filter' => 'role:ADMIN'], static function (RouteCollection $routes): void {
            $routes->get('', 'DocenteController::index');
            $routes->post('', 'DocenteController::create');
            $routes->put('(:num)', 'DocenteController::update/$1');
            $routes->delete('(:num)', 'DocenteController::delete/$1');
            $routes->post('(:num)/crear-cuenta', 'DocenteController::crearCuenta/$1');
        });
        $routes->group('asignaciones', ['filter' => 'role:ADMIN'], static function (RouteCollection $routes): void {
            $routes->get('', 'DocenteController::listAsignaciones');
            $routes->post('', 'DocenteController::createAsignacion');
            $routes->post('(:num)/desactivar', 'DocenteController::desactivarAsignacion/$1');
            $routes->delete('(:num)', 'DocenteController::deleteAsignacion/$1');
        });

        // Inscripciones y Promoción (exclusivo ADMIN)
        $routes->group('inscripciones', ['filter' => 'role:ADMIN'], static function (RouteCollection $routes): void {
            $routes->get('', 'InscripcionController::index');
            $routes->post('', 'InscripcionController::create');
            $routes->put('(:num)', 'InscripcionController::update/$1');
            $routes->delete('(:num)', 'InscripcionController::delete/$1');
            $routes->get('candidatos-promocion', 'InscripcionController::candidatosPromocion');
            $routes->post('promover', 'InscripcionController::promover');
        });

        // Asistencias
        $routes->get('asistencias/hoy', 'AsistenciaController::hoy', ['filter' => 'role:DOCENTE']);
        $routes->post('asistencias/pase-lista', 'AsistenciaController::guardarPaseLista', ['filter' => 'role:DOCENTE']);
        $routes->get('asistencias', 'AsistenciaController::index');
        $routes->post('asistencias/(:num)/justificar', 'AsistenciaController::justificar/$1', ['filter' => 'role:ADMIN']);
        $routes->get('asistencias/exportar-excel', 'AsistenciaController::exportarExcel');
        $routes->get('asistencias/plantilla-excel', 'AsistenciaController::plantillaExcel', ['filter' => 'role:ADMIN']);
        $routes->post('asistencias/importar-excel', 'AsistenciaController::importarExcel', ['filter' => 'role:ADMIN']);

        // Evaluaciones: Períodos y Actividades
        $routes->get('periodos', 'EvaluacionController::listPeriodos');
        $routes->post('periodos', 'EvaluacionController::createPeriodo', ['filter' => 'role:ADMIN']);
        $routes->put('periodos/(:num)', 'EvaluacionController::updatePeriodo/$1', ['filter' => 'role:ADMIN']);
        $routes->delete('periodos/(:num)', 'EvaluacionController::deletePeriodo/$1', ['filter' => 'role:ADMIN']);

        $routes->get('actividades', 'EvaluacionController::listActividades');
        $routes->post('actividades', 'EvaluacionController::createActividad', ['filter' => 'role:DOCENTE']);
        $routes->put('actividades/(:num)', 'EvaluacionController::updateActividad/$1', ['filter' => 'role:DOCENTE']);
        $routes->delete('actividades/(:num)', 'EvaluacionController::deleteActividad/$1', ['filter' => 'role:DOCENTE']);

        // Calificaciones (Sábana)
        $routes->get('calificaciones/sabana', 'CalificacionController::sabana');
        $routes->post('calificaciones/guardar-sabana', 'CalificacionController::guardarSabana', ['filter' => 'role:DOCENTE']);

        // Reportes y Boletas PDF
        $routes->get('reportes/boletas', 'ReporteController::listBoletas');
        $routes->get('reportes/boleta-pdf', 'ReporteController::boletaPdf');
        $routes->get('reportes/estadisticas', 'ReporteController::estadisticas', ['filter' => 'role:ADMIN']);

        // Incidencias (exclusivo ADMIN)
        $routes->group('incidencias', ['filter' => 'role:ADMIN'], static function (RouteCollection $routes): void {
            $routes->get('', 'IncidenciaController::index');
            $routes->get('(:num)', 'IncidenciaController::show/$1');
            $routes->post('', 'IncidenciaController::create');
            $routes->put('(:num)', 'IncidenciaController::update/$1');
            $routes->delete('(:num)', 'IncidenciaController::delete/$1');
        });

        // Solicitudes de Faltas de Docentes
        $routes->get('solicitudes-faltas', 'SolicitudFaltaController::index');
        $routes->post('solicitudes-faltas', 'SolicitudFaltaController::create', ['filter' => 'role:DOCENTE']);
        $routes->post('solicitudes-faltas/(:num)/confirmar', 'SolicitudFaltaController::confirmar/$1', ['filter' => 'role:ADMIN']);
        $routes->post('solicitudes-faltas/(:num)/rechazar', 'SolicitudFaltaController::rechazar/$1', ['filter' => 'role:ADMIN']);
        $routes->get('solicitudes-faltas/exportar-pdf', 'SolicitudFaltaController::exportarPdf', ['filter' => 'role:ADMIN']);
        $routes->get('solicitudes-faltas/exportar-excel', 'SolicitudFaltaController::exportarExcel', ['filter' => 'role:ADMIN']);

        // Inventario y Control de Activos Escolares (exclusivo ADMIN - RN-INV-01, RN-INV-14)
        $routes->group('inventario', ['namespace' => 'App\Controllers\Api\Inventario', 'filter' => 'role:ADMIN'], static function (RouteCollection $routes): void {
            $routes->get('dashboard', 'DashboardController::resumen');
            $routes->get('auditoria', 'DashboardController::auditoria');

            $routes->get('categorias', 'CategoriaController::index');
            $routes->post('categorias', 'CategoriaController::create');
            $routes->put('categorias/(:num)', 'CategoriaController::update/$1');
            $routes->delete('categorias/(:num)', 'CategoriaController::delete/$1');

            $routes->get('ubicaciones', 'UbicacionController::index');
            $routes->post('ubicaciones', 'UbicacionController::create');
            $routes->put('ubicaciones/(:num)', 'UbicacionController::update/$1');
            $routes->delete('ubicaciones/(:num)', 'UbicacionController::delete/$1');

            $routes->get('responsables', 'ResponsableController::index');
            $routes->get('responsables/(:num)', 'ResponsableController::show/$1');
            $routes->post('responsables', 'ResponsableController::create');
            $routes->put('responsables/(:num)', 'ResponsableController::update/$1');
            $routes->delete('responsables/(:num)', 'ResponsableController::delete/$1');

            $routes->get('productos', 'ProductoController::index');
            $routes->get('productos/(:num)', 'ProductoController::show/$1');
            $routes->post('productos', 'ProductoController::create');
            $routes->post('productos/(:num)', 'ProductoController::update/$1');
            $routes->put('productos/(:num)', 'ProductoController::update/$1');
            $routes->post('productos/(:num)/estatus', 'ProductoController::cambiarEstatus/$1');

            $routes->get('asignaciones', 'AsignacionController::index');
            $routes->post('asignaciones', 'AsignacionController::create');

            $routes->get('movimientos', 'MovimientoController::index');
            $routes->post('movimientos', 'MovimientoController::create');

            $routes->get('mantenimientos', 'MantenimientoController::index');
            $routes->post('mantenimientos', 'MantenimientoController::create');
            $routes->put('mantenimientos/(:num)', 'MantenimientoController::update/$1');

            $routes->get('bajas', 'BajaController::index');
            $routes->post('bajas', 'BajaController::create');

            $routes->get('reportes/datos', 'ReporteController::datos');
            $routes->get('reportes/pdf', 'ReporteController::pdf');
            $routes->get('reportes/excel', 'ReporteController::excel');
        });
    });
});

// Fallback SPA Angular para rutas web (excluyendo api/*)
$routes->get('(?!api(?:/|$)).*', 'Home::index');
