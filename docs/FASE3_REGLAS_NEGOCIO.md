# FASE 3 — Documentación de Reglas de Negocio y Seguridad

Todas las reglas documentadas en este archivo fueron verificadas directamente contra `database/control_escolar.sql`, `core/Validator.php`, `core/Auth.php` y `controllers/*.php` del proyecto original, y deberán conservarse de forma idéntica en CodeIgniter 4 y Angular.

---

## 1. Reglas de Negocio (RN-01 a RN-10)

### RN-01: CURP única de 18 caracteres
* **Base de datos:** `alumnos.curp CHAR(18) NOT NULL`, `UNIQUE KEY uq_alumnos_curp (curp)`, `CHECK (CHAR_LENGTH(curp) = 18)`.
* **Servidor (`Validator::isValidCurp`):** Normaliza a mayúsculas, exige exactamente 18 caracteres y valida el patrón oficial RENAPO:
  `/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HM](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[0-9A-Z]\d$/`
* **Respuestas HTTP:** `422` si formato inválido; `409` si la CURP ya existe.

### RN-02: Datos mínimos en alta de Alumnos y Docentes
* **Alumnos:** El alta solicita únicamente `curp`, `nombre`, `apellido_paterno`, `apellido_materno` (y `activo` opcional en edición).
* **Docentes:** El alta solicita únicamente `nombre`, `apellido_paterno`, `apellido_materno`. La cuenta de usuario se crea/vincula de forma independiente (`crearCuenta`).

### RN-03: Asignación exclusiva 1:1 de Docente Titular y Grupo por Ciclo
* **Base de datos:** Tabla `asignaciones_docentes` con columna generada `activo_flag` (`IF(activo = 1, 1, NULL)`) y dos llaves únicas:
  * `uq_asignacion_docente_ciclo (id_docente, id_ciclo, activo_flag)` — un docente solo puede tener un grupo titular activo por ciclo.
  * `uq_asignacion_grupo_ciclo (id_grupo, id_ciclo, activo_flag)` — un grupo solo puede tener un docente titular activo por ciclo.
* **Respuestas HTTP:** `409 Conflict` si el docente o el grupo ya tienen asignación activa en el ciclo escolar.

### RN-04: Inscripción única de Alumno por Ciclo Escolar
* **Base de datos:** `inscripciones` con `UNIQUE KEY uq_inscripcion_alumno_ciclo (id_alumno, id_ciclo)`.
* **Regla:** Un alumno solo puede estar inscrito una vez por ciclo escolar (en un grado y grupo específico).
* **Promoción:** El módulo soporta listar candidatos del ciclo anterior y promoverlos en lote al ciclo activo evitando duplicados.
* **Respuestas HTTP:** `409 Conflict` si el alumno ya está inscrito en el ciclo.

### RN-05: Materias pertenecientes a un Grado Académico
* **Base de datos:** `materias.id_grado` con FK a `grados(id_grado)`, `UNIQUE(clave)` y `UNIQUE(id_grado, nombre)`.
* **Regla:** Toda actividad y sábana de calificaciones valida que la materia corresponda al grado del grupo titular del docente.

### RN-06: Control de Acceso Basado en Roles (`ADMIN` vs `DOCENTE`)
* **Roles existentes:** `ENUM('ADMIN', 'DOCENTE')`.
* **Restricciones clave:**
  * `ADMIN`: Gestión completa de catálogos (grados, grupos, materias, ciclos), alumnos (CRUD + importación Excel), docentes y asignaciones, inscripciones, justificación de faltas, períodos de evaluación, estadísticas globales e incidencias.
  * `DOCENTE`: Acceso limitado a su grupo titular activo (`Mi Grupo`, exportación Excel/PDF de su grupo), pase de lista diario de su grupo, gestión de actividades y captura de calificaciones en su grupo/materias, consulta de boletas de su grupo.
* **Respuestas HTTP:** `401` si no autenticado; `403` si el rol no tiene permiso o intenta acceder a datos de otro grupo/docente.

### RN-07: Pase de Lista Diario por Docente
* **Regla:** Los docentes solamente pueden registrar asistencia de la **fecha actual del servidor** (`America/Mexico_City`, `Y-m-d`).
* **Bloqueo:** Al guardar el pase de lista, todos los registros quedan con `bloqueada = 1`. Cualquier intento de re-enviar o modificar el pase de lista del mismo día responde `409 Conflict`.
* **Estados permitidos:** `ASISTENCIA`, `FALTA`, `RETARDO` (en pase de lista docente).

### RN-08: Justificación de Faltas exclusiva del Administrador
* **Base de datos:** Campos `motivo_justificacion`, `justificada_por` (FK a `usuarios`), `fecha_justificacion`.
* **Regla:** Solo `ADMIN` puede cambiar una `FALTA` a `JUSTIFICADA` registrando motivo, usuario y timestamp (`HTTP 403` para `DOCENTE`).

### RN-09: Edición de Actividades y Calificaciones solo en Períodos Vigentes
* **Regla:** El docente solo puede crear, editar o eliminar actividades y guardar calificaciones en la sábana cuando el período de evaluación seleccionado está `activo = 1` y la fecha actual está dentro del rango (`CURDATE() BETWEEN fecha_inicio AND fecha_fin`).
* **Calificaciones:** Rango válido `0.00` a `10.00` (`chk_calificaciones_rango`); nota mínima aprobatoria configurable (`MIN_PASSING_GRADE = 6.0`).
* **Respuestas HTTP:** `403 Forbidden` si el período está cerrado o fuera de fechas vigentes.

### RN-10: Registro y Gestión de Incidencias exclusivo del Administrador
* **Base de datos:** `incidencias` (`modalidad`: `ALUMNO_DOCENTE` | `ALUMNO_ALUMNO`; `estado`: `ABIERTA` | `EN_SEGUIMIENTO` | `CERRADA`) e `incidencia_participantes` con triggers `trg_inc_participante_bi` y `trg_inc_participante_bu` que garantizan coherencia entre `tipo_participante`, `id_alumno` e `id_docente`.
* **Regla:** Solo `ADMIN` puede consultar, crear, actualizar y eliminar incidencias (`HTTP 403` para `DOCENTE`).

---

## 2. Reglas de Seguridad y Estrategia Cross-Domain

1. **Hash de contraseñas:** `password_hash()` / `password_verify()` (bcrypt `$2y$12$...`).
2. **Autenticación Cross-Domain (Vercel ↔ Railway):**
   * No se almacenan contraseñas ni tokens de larga duración en `localStorage`.
   * **Access Token (JWT HS256/EdDSA de vida corta, 15 min):** Se mantiene únicamente en memoria dentro de `AuthService` en Angular y se envía en `Authorization: Bearer <token>`.
   * **Refresh Token (vida de 2–8 h):** Emitido por CodeIgniter 4 en una cookie `HttpOnly; Secure; SameSite=None; Path=/api/v1/auth` (en desarrollo local HTTP sin HTTPS, configurable vía `.env` con `SameSite=Lax`).
   * **CORS Restringido:** Solo permite el origen configurado en `CORS_ALLOWED_ORIGINS` (dominio de Vercel en producción, `http://localhost:4200` en desarrollo) con `Access-Control-Allow-Credentials: true`.
3. **Integridad de consultas y archivos:**
   * Cero SQL en controladores; uso exclusivo de Modelos con consultas preparadas (`utf8mb4` y `time_zone = '-06:00'`).
   * Validación estricta de cargas Excel por extensión, tamaño máximo (`5 MB`) y MIME real (`finfo`).
   * Cabeceras de seguridad (`X-Content-Type-Options: nosniff`, `Cache-Control: no-store` en endpoints sensibles).
