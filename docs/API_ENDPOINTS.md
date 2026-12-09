# Documentación de Endpoints — API REST Sistema Control Escolar (`/api/v1`)

Todas las respuestas siguen el formato estándar:
```json
{
  "success": true,
  "message": "Descripción del resultado",
  "data": {}
}
```

Códigos HTTP utilizados: `200` (OK), `201` (Creado), `204` (Preflight CORS), `400` (Solicitud incorrecta), `401` (No autenticado), `403` (Sin permisos / fuera de regla), `404` (No encontrado), `409` (Conflicto de datos / duplicado), `422` (Error de validación), `500` (Error interno).

---

## 1. Salud y Autenticación
| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/health` | Público | Verifica estado de API y conexión MySQL |
| `POST` | `/api/v1/auth/login` | Público | Autentica usuario, retorna `access_token` y emite cookie `TELESEC_REFRESH` |
| `POST` | `/api/v1/auth/refresh` | Cookie Refresh | Renueva `access_token` y rota cookie `TELESEC_REFRESH` |
| `POST` | `/api/v1/auth/logout` | Público | Limpia cookie `TELESEC_REFRESH` |
| `GET` | `/api/v1/auth/me` | JWT | Devuelve el perfil del usuario autenticado |

## 2. Dashboard
| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/dashboard/resumen` | JWT (`ADMIN` / `DOCENTE`) | KPIs, asistencias y estadísticas del ciclo activo |

## 3. Catálogos (Grados, Grupos, Materias, Ciclos)
| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/grados` | JWT | Lista grados (`?activos=1`) |
| `POST` | `/api/v1/grados` | JWT + `ADMIN` | Crea grado |
| `PUT` | `/api/v1/grados/{id}` | JWT + `ADMIN` | Actualiza grado |
| `DELETE` | `/api/v1/grados/{id}` | JWT + `ADMIN` | Elimina grado (409 si tiene dependencias) |
| `GET` | `/api/v1/grupos` | JWT | Lista grupos (`?id_grado=&activos=1`) |
| `POST` | `/api/v1/grupos` | JWT + `ADMIN` | Crea grupo |
| `PUT` | `/api/v1/grupos/{id}` | JWT + `ADMIN` | Actualiza grupo |
| `DELETE` | `/api/v1/grupos/{id}` | JWT + `ADMIN` | Elimina grupo |
| `GET` | `/api/v1/materias` | JWT | Lista materias (`?id_grado=&activos=1`) |
| `POST` | `/api/v1/materias` | JWT + `ADMIN` | Crea materia asociada a grado (RN-05) |
| `PUT` | `/api/v1/materias/{id}` | JWT + `ADMIN` | Actualiza materia |
| `DELETE` | `/api/v1/materias/{id}` | JWT + `ADMIN` | Elimina materia |
| `GET` | `/api/v1/ciclos` | JWT | Lista ciclos escolares |
| `POST` | `/api/v1/ciclos` | JWT + `ADMIN` | Crea ciclo escolar |
| `PUT` | `/api/v1/ciclos/{id}` | JWT + `ADMIN` | Actualiza ciclo escolar |
| `POST` | `/api/v1/ciclos/{id}/activar` | JWT + `ADMIN` | Activa ciclo y genera períodos |
| `DELETE` | `/api/v1/ciclos/{id}` | JWT + `ADMIN` | Elimina ciclo inactivo sin dependencias |

## 4. Alumnos, Docentes e Inscripciones
| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/alumnos` | JWT | Lista alumnos (`ADMIN`: todos; `DOCENTE`: solo su grupo activo) |
| `POST` | `/api/v1/alumnos` | JWT + `ADMIN` | Crea alumno (RN-01 CURP única, RN-02) |
| `PUT` | `/api/v1/alumnos/{id}` | JWT + `ADMIN` | Actualiza alumno |
| `DELETE` | `/api/v1/alumnos/{id}` | JWT + `ADMIN` | Elimina alumno |
| `GET` | `/api/v1/alumnos/exportar-excel` | JWT + `DOCENTE` | Descarga `.xlsx` de alumnos del grupo titular |
| `GET` | `/api/v1/alumnos/exportar-pdf` | JWT + `DOCENTE` | Descarga `.pdf` (FPDF) de alumnos del grupo titular |
| `GET` | `/api/v1/alumnos/plantilla-excel` | JWT + `ADMIN` | Descarga plantilla `.xlsx` para ingreso masivo |
| `POST` | `/api/v1/alumnos/importar-excel` | JWT + `ADMIN` | Importa alumnos e inscripciones desde Excel (`multipart/form-data`) |
| `GET/POST/PUT/DELETE` | `/api/v1/docentes` | JWT + `ADMIN` | CRUD docentes |
| `POST` | `/api/v1/docentes/{id}/crear-cuenta` | JWT + `ADMIN` | Crea usuario `DOCENTE` y lo vincula |
| `GET/POST/DELETE` | `/api/v1/asignaciones` | JWT + `ADMIN` | Gestión de titularidad 1:1 por ciclo (RN-03) |
| `POST` | `/api/v1/asignaciones/{id}/desactivar` | JWT + `ADMIN` | Desactiva asignación |
| `GET/POST/PUT/DELETE` | `/api/v1/inscripciones` | JWT + `ADMIN` | CRUD inscripciones (RN-04) |
| `GET` | `/api/v1/inscripciones/candidatos-promocion` | JWT + `ADMIN` | Lista alumnos del ciclo previo pendientes de promover |
| `POST` | `/api/v1/inscripciones/promover` | JWT + `ADMIN` | Promueve o egresa alumnos en lote |

## 5. Asistencias, Evaluaciones, Calificaciones, Reportes e Incidencias
| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/asistencias/hoy` | JWT + `DOCENTE` | Lista diaria del grupo y estado de bloqueo (RN-07) |
| `POST` | `/api/v1/asistencias/pase-lista` | JWT + `DOCENTE` | Guarda y bloquea pase de lista del día actual (RN-07) |
| `GET` | `/api/v1/asistencias` | JWT | Consulta filtrada + resumen |
| `POST` | `/api/v1/asistencias/{id}/justificar` | JWT + `ADMIN` | Justifica una falta (RN-08) |
| `GET` | `/api/v1/asistencias/exportar-excel` | JWT | Exporta asistencias filtradas `.xlsx` |
| `GET` | `/api/v1/asistencias/plantilla-excel` | JWT + `ADMIN` | Descarga plantilla `.xlsx` |
| `POST` | `/api/v1/asistencias/importar-excel` | JWT + `ADMIN` | Importa asistencias desde Excel |
| `GET/POST/PUT/DELETE` | `/api/v1/periodos` | JWT (`ADMIN` escritura) | Gestión de períodos de evaluación |
| `GET/POST/PUT/DELETE` | `/api/v1/actividades` | JWT (`DOCENTE` escritura) | Actividades en períodos vigentes (RN-09) |
| `GET` | `/api/v1/calificaciones/sabana` | JWT | Sábana alumnos × actividades |
| `POST` | `/api/v1/calificaciones/guardar-sabana` | JWT + `DOCENTE` | Guarda calificaciones en período vigente (RN-09) |
| `GET` | `/api/v1/reportes/boletas` | JWT | Alumnos con promedio para boletas |
| `GET` | `/api/v1/reportes/boleta-pdf` | JWT | Genera boleta individual PDF (`?id_inscripcion=`) |
| `GET` | `/api/v1/reportes/estadisticas` | JWT + `ADMIN` | Estadísticas reales de aprobación para Chart.js |
| `GET/POST/PUT/DELETE` | `/api/v1/incidencias` | JWT + `ADMIN` | Gestión de incidencias y participantes (RN-10) |

## 6. Inventario y Control de Activos Escolares (Exclusivo `ADMIN`)
Todos los endpoints bajo `/api/v1/inventario/*` requieren JWT válido y rol `ADMIN`. Cualquier petición con rol `DOCENTE` recibe `HTTP 403`.

| Método | Endpoint | Auth / Rol | Descripción |
|---|---|---|---|
| `GET` | `/api/v1/inventario/dashboard` | JWT + `ADMIN` | KPIs, gráficas por categoría/ubicación y últimos movimientos |
| `GET` | `/api/v1/inventario/auditoria` | JWT + `ADMIN` | Bitácora de auditoría del inventario |
| `GET/POST/PUT/DELETE` | `/api/v1/inventario/categorias` | JWT + `ADMIN` | CRUD de categorías (bloquea borrado con productos asociados) |
| `GET/POST/PUT/DELETE` | `/api/v1/inventario/ubicaciones` | JWT + `ADMIN` | CRUD de ubicaciones físicas (edificio, piso, área, aula, etc.) |
| `GET/POST/PUT/DELETE` | `/api/v1/inventario/responsables` | JWT + `ADMIN` | CRUD de responsables y consulta de resguardos (`GET /{id}`) |
| `GET/POST` | `/api/v1/inventario/productos` | JWT + `ADMIN` | Listado filtrado y alta con código automático `ESC-000001` |
| `GET/PUT/POST` | `/api/v1/inventario/productos/{id}` | JWT + `ADMIN` | Detalle y edición de artículo (código inmutable) |
| `POST` | `/api/v1/inventario/productos/{id}/estatus` | JWT + `ADMIN` | Cambio de estatus administrativo y estado físico con historial |
| `GET/POST` | `/api/v1/inventario/asignaciones` | JWT + `ADMIN` | Historial y asignación de resguardos (bloquea inactivos RN-INV-08) |
| `GET/POST` | `/api/v1/inventario/movimientos` | JWT + `ADMIN` | Historial inmutable y registro de entradas, salidas y traslados |
| `GET/POST/PUT` | `/api/v1/inventario/mantenimientos` | JWT + `ADMIN` | Registro y seguimiento de mantenimientos preventivos/correctivos |
| `GET/POST` | `/api/v1/inventario/bajas` | JWT + `ADMIN` | Baja definitiva conservando registro histórico (RN-INV-04) |
| `GET` | `/api/v1/inventario/reportes/datos` | JWT + `ADMIN` | Datos filtrados para los 10 tipos de reportes |
| `GET` | `/api/v1/inventario/reportes/pdf` | JWT + `ADMIN` | Descarga de reporte PDF (FPDF) con firmas |
| `GET` | `/api/v1/inventario/reportes/excel` | JWT + `ADMIN` | Descarga de reporte Excel `.xlsx` (PhpSpreadsheet) |
