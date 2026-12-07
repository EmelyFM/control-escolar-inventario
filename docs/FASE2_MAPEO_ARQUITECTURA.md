# FASE 2 — Mapeo de Controladores, Modelos, Vistas y Rutas

Este documento mapea la arquitectura del proyecto original (`ControlEsc` PHP MVC propio) hacia la arquitectura destino separada (**CodeIgniter 4 API REST** + **Angular Standalone**).

---

## 1. Inventario de Modelos (`models/` -> `backend/control-escolar-api/app/Models/`)

| Modelo Original | Tabla(s) Principal(es) | Modelo Destino (CI4) | Responsabilidad Principal |
|---|---|---|---|
| `UsuarioModel.php` | `usuarios`, `docentes`, `asignaciones_docentes`, `ciclos_escolares`, `periodos_evaluacion` | `UsuarioModel.php` | Autenticación, perfil completo de usuario/docente y consulta de ciclo/período activo |
| `AlumnoModel.php` | `alumnos`, `inscripciones`, `grupos`, `grados` | `AlumnoModel.php` | CRUD de alumnos, validación de CURP única, listado por docente titular e importación masiva |
| `DocenteModel.php` | `docentes`, `usuarios`, `asignaciones_docentes`, `grupos`, `ciclos_escolares` | `DocenteModel.php` | CRUD de docentes, vinculación de cuenta de usuario y gestión de asignaciones 1:1 por ciclo |
| `GradoModel.php` | `grados` | `GradoModel.php` | Catálogo de grados escolares (1°, 2°, 3°) |
| `GrupoModel.php` | `grupos`, `grados` | `GrupoModel.php` | Catálogo de grupos por grado |
| `MateriaModel.php` | `materias`, `grados` | `MateriaModel.php` | Catálogo de materias asociadas a un grado académico |
| `CicloEscolarModel.php` | `ciclos_escolares` | `CicloEscolarModel.php` | CRUD de ciclos escolares y activación exclusiva de ciclo (`activo_flag`) |
| `InscripcionModel.php` | `inscripciones`, `alumnos`, `grupos`, `grados`, `ciclos_escolares` | `InscripcionModel.php` | Inscripciones por ciclo, cambio de estado/grupo, candidatos y promoción de ciclo |
| `AsistenciaModel.php` | `asistencias`, `inscripciones`, `alumnos`, `docentes` | `AsistenciaModel.php` | Pase de lista diario, historial, justificación de faltas y carga masiva Excel |
| `EvaluacionModel.php` | `periodos_evaluacion`, `actividades`, `materias`, `asignaciones_docentes` | `EvaluacionModel.php` | Gestión de períodos de evaluación y actividades académicas con ponderación |
| `CalificacionModel.php` | `calificaciones`, `actividades`, `inscripciones`, `materias`, `periodos_evaluacion` | `CalificacionModel.php` | Consulta y guardado transaccional de sábana de calificaciones y cálculo de promedios |
| `ReporteModel.php` | Múltiples tablas académicas | `ReporteModel.php` | Estadísticas para Dashboard (Admin/Docente), reportes filtrados y datos para boletas PDF |
| `IncidenciaModel.php` | `incidencias`, `incidencia_participantes`, `alumnos`, `docentes` | `IncidenciaModel.php` | CRUD transaccional de incidencias y sus participantes (`ALUMNO` / `DOCENTE`) |

---

## 2. Mapeo Completo de Rutas, Controladores y Permisos

Formato estándar de respuesta JSON en todos los endpoints de la API:

```json
{
  "success": true,
  "message": "Operación realizada correctamente",
  "data": {}
}
```

### 2.1 Autenticación (`AuthController` -> `Api\AuthController`)

| Ruta Original | Método | Ruta API CI4 (`/api/v1/...`) | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `auth/login` | GET | *(Solo SPA)* | Público | `views/auth/login.php` | `LoginComponent` |
| `api/auth/login` | POST | `POST /auth/login` | Público | — | `AuthService.login()` |
| `api/auth/logout` | POST | `POST /auth/logout` | Autenticado | — | `AuthService.logout()` |
| `api/auth/me` | GET | `GET /auth/me` | Autenticado | — | `AuthService.me()` |
| *(Nuevo para cross-domain)* | POST | `POST /auth/refresh` | Cookie Refresh | — | `AuthInterceptor` |

### 2.2 Dashboard (`DashboardController` -> `Api\DashboardController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `dashboard/index` | GET | *(Solo SPA)* | `ADMIN`, `DOCENTE` | `views/dashboard/index.php` | `DashboardComponent` |
| `api/dashboard/resumen` | GET | `GET /dashboard/resumen` | `ADMIN`, `DOCENTE` | — | `DashboardService.getResumen()` |

### 2.3 Grados (`GradoController` -> `Api\GradoController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `grados/index` | GET | *(Solo SPA)* | `ADMIN` | `views/grados/index.php` | `GradosComponent` |
| `api/grados/list` | GET | `GET /grados` | `ADMIN`, `DOCENTE` | — | `GradosService.list()` |
| `api/grados/store` | POST | `POST /grados` | `ADMIN` | — | `GradosService.create()` |
| `api/grados/update` | PUT/POST | `PUT /grados/{id}` | `ADMIN` | — | `GradosService.update()` |
| `api/grados/delete` | DELETE/POST | `DELETE /grados/{id}` | `ADMIN` | — | `GradosService.delete()` |

### 2.4 Grupos (`GrupoController` -> `Api\GrupoController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `grupos/index` | GET | *(Solo SPA)* | `ADMIN` | `views/grupos/index.php` | `GruposComponent` |
| `api/grupos/list` | GET | `GET /grupos` | `ADMIN`, `DOCENTE` | — | `GruposService.list()` |
| `api/grupos/store` | POST | `POST /grupos` | `ADMIN` | — | `GruposService.create()` |
| `api/grupos/update` | PUT/POST | `PUT /grupos/{id}` | `ADMIN` | — | `GruposService.update()` |
| `api/grupos/delete` | DELETE/POST | `DELETE /grupos/{id}` | `ADMIN` | — | `GruposService.delete()` |

### 2.5 Materias (`MateriaController` -> `Api\MateriaController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `materias/index` | GET | *(Solo SPA)* | `ADMIN` | `views/materias/index.php` | `MateriasComponent` |
| `api/materias/list` | GET | `GET /materias` | `ADMIN`, `DOCENTE` | — | `MateriasService.list()` |
| `api/materias/store` | POST | `POST /materias` | `ADMIN` | — | `MateriasService.create()` |
| `api/materias/update` | PUT/POST | `PUT /materias/{id}` | `ADMIN` | — | `MateriasService.update()` |
| `api/materias/delete` | DELETE/POST | `DELETE /materias/{id}` | `ADMIN` | — | `MateriasService.delete()` |

### 2.6 Ciclos Escolares (`CicloEscolarController` -> `Api\CicloEscolarController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `ciclos/index` | GET | *(Solo SPA)* | `ADMIN` | `views/ciclos/index.php` | `CiclosComponent` |
| `api/ciclos/list` | GET | `GET /ciclos` | `ADMIN`, `DOCENTE` | — | `CiclosService.list()` |
| `api/ciclos/store` | POST | `POST /ciclos` | `ADMIN` | — | `CiclosService.create()` |
| `api/ciclos/update` | PUT/POST | `PUT /ciclos/{id}` | `ADMIN` | — | `CiclosService.update()` |
| `api/ciclos/activar` | POST | `POST /ciclos/{id}/activar` | `ADMIN` | — | `CiclosService.activar()` |
| `api/ciclos/delete` | DELETE/POST | `DELETE /ciclos/{id}` | `ADMIN` | — | `CiclosService.delete()` |

### 2.7 Alumnos (`AlumnoController` -> `Api\AlumnoController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `alumnos/index` | GET | *(Solo SPA)* | `ADMIN` | `views/alumnos/index.php` | `AlumnosComponent` |
| `alumnos/mi-grupo` | GET | *(Solo SPA)* | `DOCENTE` | `views/alumnos/mi_grupo.php` | `MiGrupoComponent` |
| `api/alumnos/list` | GET | `GET /alumnos` | `ADMIN`, `DOCENTE` | — | `AlumnosService.list()` |
| `api/alumnos/store` | POST | `POST /alumnos` | `ADMIN` | — | `AlumnosService.create()` |
| `api/alumnos/update` | PUT/POST | `PUT /alumnos/{id}` | `ADMIN` | — | `AlumnosService.update()` |
| `api/alumnos/delete` | DELETE/POST | `DELETE /alumnos/{id}` | `ADMIN` | — | `AlumnosService.delete()` |
| `api/alumnos/exportar-excel` | GET | `GET /alumnos/exportar-excel` | `DOCENTE` | — | `AlumnosService.exportarExcel()` |
| `api/alumnos/exportar-pdf` | GET | `GET /alumnos/exportar-pdf` | `DOCENTE` | — | `AlumnosService.exportarPdf()` |
| `api/alumnos/plantilla-excel` | GET | `GET /alumnos/plantilla-excel` | `ADMIN` | — | `AlumnosService.plantillaExcel()` |
| `api/alumnos/importar-excel` | POST | `POST /alumnos/importar-excel` | `ADMIN` | — | `AlumnosService.importarExcel()` |

### 2.8 Docentes y Asignaciones (`DocenteController` -> `Api\DocenteController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `docentes/index` | GET | *(Solo SPA)* | `ADMIN` | `views/docentes/index.php` | `DocentesComponent` |
| `api/docentes/list` | GET | `GET /docentes` | `ADMIN` | — | `DocentesService.list()` |
| `api/docentes/store` | POST | `POST /docentes` | `ADMIN` | — | `DocentesService.create()` |
| `api/docentes/update` | PUT/POST | `PUT /docentes/{id}` | `ADMIN` | — | `DocentesService.update()` |
| `api/docentes/delete` | DELETE/POST | `DELETE /docentes/{id}` | `ADMIN` | — | `DocentesService.delete()` |
| `api/docentes/crear-cuenta` | POST | `POST /docentes/{id}/crear-cuenta` | `ADMIN` | — | `DocentesService.crearCuenta()` |
| `api/asignaciones/list` | GET | `GET /asignaciones` | `ADMIN` | — | `DocentesService.listAsignaciones()` |
| `api/asignaciones/store` | POST | `POST /asignaciones` | `ADMIN` | — | `DocentesService.createAsignacion()` |
| `api/asignaciones/desactivar` | POST | `POST /asignaciones/{id}/desactivar` | `ADMIN` | — | `DocentesService.desactivarAsignacion()` |
| `api/asignaciones/delete` | DELETE/POST | `DELETE /asignaciones/{id}` | `ADMIN` | — | `DocentesService.deleteAsignacion()` |

### 2.9 Inscripciones (`InscripcionController` -> `Api\InscripcionController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `inscripciones/index` | GET | *(Solo SPA)* | `ADMIN` | `views/inscripciones/index.php` | `InscripcionesComponent` |
| `api/inscripciones/list` | GET | `GET /inscripciones` | `ADMIN` | — | `InscripcionesService.list()` |
| `api/inscripciones/store` | POST | `POST /inscripciones` | `ADMIN` | — | `InscripcionesService.create()` |
| `api/inscripciones/update` | PUT/POST | `PUT /inscripciones/{id}` | `ADMIN` | — | `InscripcionesService.update()` |
| `api/inscripciones/delete` | DELETE/POST | `DELETE /inscripciones/{id}` | `ADMIN` | — | `InscripcionesService.delete()` |
| `api/inscripciones/candidatos-promocion` | GET | `GET /inscripciones/candidatos-promocion` | `ADMIN` | — | `InscripcionesService.candidatosPromocion()` |
| `api/inscripciones/promover` | POST | `POST /inscripciones/promover` | `ADMIN` | — | `InscripcionesService.promover()` |

### 2.10 Asistencias (`AsistenciaController` -> `Api\AsistenciaController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `asistencias/pase-lista` | GET | *(Solo SPA)* | `DOCENTE` | `views/asistencias/pase_lista.php` | `PaseListaComponent` |
| `asistencias/index` | GET | *(Solo SPA)* | `ADMIN`, `DOCENTE` | `views/asistencias/index.php` | `AsistenciasComponent` |
| `api/asistencias/hoy` | GET | `GET /asistencias/hoy` | `DOCENTE` | — | `AsistenciasService.hoy()` |
| `api/asistencias/pase-lista` | POST | `POST /asistencias/pase-lista` | `DOCENTE` | — | `AsistenciasService.guardarPaseLista()` |
| `api/asistencias/list` | GET | `GET /asistencias` | `ADMIN`, `DOCENTE` | — | `AsistenciasService.list()` |
| `api/asistencias/justificar` | POST/PUT | `POST /asistencias/{id}/justificar` | `ADMIN` | — | `AsistenciasService.justificar()` |
| `api/asistencias/exportar-excel` | GET | `GET /asistencias/exportar-excel` | `ADMIN`, `DOCENTE` | — | `AsistenciasService.exportarExcel()` |
| `api/asistencias/plantilla-excel` | GET | `GET /asistencias/plantilla-excel` | `ADMIN` | — | `AsistenciasService.plantillaExcel()` |
| `api/asistencias/importar-excel` | POST | `POST /asistencias/importar-excel` | `ADMIN` | — | `AsistenciasService.importarExcel()` |

### 2.11 Evaluaciones (`EvaluacionController` -> `Api\EvaluacionController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `evaluaciones/periodos` | GET | *(Solo SPA)* | `ADMIN` | `views/evaluaciones/periodos.php` | `PeriodosComponent` |
| `api/periodos/list` | GET | `GET /periodos` | `ADMIN`, `DOCENTE` | — | `EvaluacionesService.listPeriodos()` |
| `api/periodos/store` | POST | `POST /periodos` | `ADMIN` | — | `EvaluacionesService.createPeriodo()` |
| `api/periodos/update` | PUT/POST | `PUT /periodos/{id}` | `ADMIN` | — | `EvaluacionesService.updatePeriodo()` |
| `api/periodos/delete` | DELETE/POST | `DELETE /periodos/{id}` | `ADMIN` | — | `EvaluacionesService.deletePeriodo()` |
| `evaluaciones/actividades` | GET | *(Solo SPA)* | `DOCENTE` | `views/evaluaciones/actividades.php` | `ActividadesComponent` |
| `api/actividades/list` | GET | `GET /actividades` | `ADMIN`, `DOCENTE` | — | `EvaluacionesService.listActividades()` |
| `api/actividades/store` | POST | `POST /actividades` | `DOCENTE` | — | `EvaluacionesService.createActividad()` |
| `api/actividades/update` | PUT/POST | `PUT /actividades/{id}` | `DOCENTE` | — | `EvaluacionesService.updateActividad()` |
| `api/actividades/delete` | DELETE/POST | `DELETE /actividades/{id}` | `DOCENTE` | — | `EvaluacionesService.deleteActividad()` |

### 2.12 Calificaciones (`CalificacionController` -> `Api\CalificacionController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `calificaciones/index` | GET | *(Solo SPA)* | `ADMIN`, `DOCENTE` | `views/calificaciones/index.php` | `CalificacionesComponent` |
| `api/calificaciones/sabana` | GET | `GET /calificaciones/sabana` | `ADMIN`, `DOCENTE` | — | `CalificacionesService.getSabana()` |
| `api/calificaciones/guardar-sabana` | POST | `POST /calificaciones/guardar-sabana` | `DOCENTE` | — | `CalificacionesService.guardarSabana()` |

### 2.13 Reportes y Boletas (`ReporteController` -> `Api\ReporteController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `reportes/boletas` | GET | *(Solo SPA)* | `ADMIN`, `DOCENTE` | `views/reportes/boletas.php` | `BoletasComponent` |
| `api/reportes/boletas` | GET | `GET /reportes/boletas` | `ADMIN`, `DOCENTE` | — | `ReportesService.listBoletas()` |
| `api/reportes/boleta-pdf` | GET | `GET /reportes/boleta-pdf` | `ADMIN`, `DOCENTE` | — | `ReportesService.descargarBoletaPdf()` |
| `reportes/estadisticas` | GET | *(Solo SPA)* | `ADMIN` | `views/reportes/estadisticas.php` | `EstadisticasComponent` |
| `api/reportes/estadisticas` | GET | `GET /reportes/estadisticas` | `ADMIN` | — | `ReportesService.getEstadisticas()` |

### 2.14 Incidencias (`IncidenciaController` -> `Api\IncidenciaController`)

| Ruta Original | Método | Ruta API CI4 | Roles Permitidos | Vista Original | Componente Angular |
|---|---|---|---|---|---|
| `incidencias/index` | GET | *(Solo SPA)* | `ADMIN` | `views/incidencias/index.php` | `IncidenciasComponent` |
| `api/incidencias/list` | GET | `GET /incidencias` | `ADMIN` | — | `IncidenciasService.list()` |
| `api/incidencias/show` | GET | `GET /incidencias/{id}` | `ADMIN` | — | `IncidenciasService.show()` |
| `api/incidencias/store` | POST | `POST /incidencias` | `ADMIN` | — | `IncidenciasService.create()` |
| `api/incidencias/update` | PUT/POST | `PUT /incidencias/{id}` | `ADMIN` | — | `IncidenciasService.update()` |
| `api/incidencias/delete` | DELETE/POST | `DELETE /incidencias/{id}` | `ADMIN` | — | `IncidenciasService.delete()` |
