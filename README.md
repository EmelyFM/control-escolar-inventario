# Sistema Web de Control Escolar para Telesecundaria

Sistema web desarrollado en **PHP 8+**, **MySQL/MariaDB (PDO)** y arquitectura **MVC (Modelo–Vista–Controlador)** pura, con operaciones asíncronas mediante **Fetch API + JSON**, interfaz **Bootstrap 5**, **DataTables**, **SweetAlert2**, **Chart.js**, **PhpSpreadsheet** (importación/exportación Excel) y **FPDF** (boletas PDF individuales).

---

## 1. Arquitectura MVC

```text
sistem/
├── index.php                  # Front Controller y enrutador central (81 rutas)
├── .htaccess                  # Bloqueo de listado y acceso HTTP directo a carpetas internas
├── composer.json              # Dependencias: phpoffice/phpspreadsheet y setasign/fpdf
├── config/
│   ├── config.php             # Constantes, zona horaria (America/Mexico_City) y parámetros BD
│   └── Database.php           # Conexión Singleton PDO (utf8mb4, prepared statements reales)
├── core/
│   ├── Auth.php               # Sesiones seguras, expiración y control de acceso por rol
│   ├── Controller.php         # Controlador base (CSRF, método HTTP, roles, vistas y JSON)
│   ├── Csrf.php               # Tokens criptográficos CSRF
│   ├── Response.php           # Salidas JSON estandarizadas {success, message, data}
│   └── Validator.php          # Validación servidor (CURP, fechas, calificaciones, Excel, XSS)
├── database/
│   └── control_escolar.sql    # Script SQL completo importable desde phpMyAdmin (15 tablas)
├── models/                    # 13 Modelos exclusivos de acceso a datos PDO
│   ├── AlumnoModel.php
│   ├── AsistenciaModel.php
│   ├── CalificacionModel.php
│   ├── CicloEscolarModel.php
│   ├── DocenteModel.php
│   ├── EvaluacionModel.php
│   ├── GradoModel.php
│   ├── GrupoModel.php
│   ├── IncidenciaModel.php
│   ├── InscripcionModel.php
│   ├── MateriaModel.php
│   ├── ReporteModel.php
│   └── UsuarioModel.php
├── controllers/               # 14 Controladores por módulo
├── views/                     # Vistas Bootstrap 5 + layouts reutilizables (header, sidebar, navbar, footer)
└── public/
    ├── css/app.css
    └── js/
        ├── api.js             # Cliente Fetch API con CSRF automático y SweetAlert2
        └── modules/           # Scripts JS por módulo
```

---

## 2. Instalación en XAMPP Local

1. Inicia **Apache** y **MySQL** desde el Panel de Control de XAMPP.
2. Verifica que la carpeta del proyecto se ubique en `C:\xampp\htdocs\PROG_WEB_AVANZADO\sistem`.
3. Importa la base de datos:
   - Abre `http://localhost/phpmyadmin`.
   - Ve a la pestaña **Importar**, selecciona `database/control_escolar.sql` y haz clic en **Importar**.
   - Alternativa por consola:
     ```bat
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\PROG_WEB_AVANZADO\sistem\database\control_escolar.sql
     ```
4. Revisa [config/config.php](config/config.php) si tu usuario/contraseña de MySQL difiere de `root` / `""`.
5. Las dependencias de Composer ya están en `vendor/`. Si necesitas reinstalarlas:
   ```bat
   composer install --no-interaction --ignore-platform-req=ext-gd
   ```
   *(Opcional: habilita `extension=gd` en `C:\xampp\php\php.ini` y reinicia Apache si deseas soporte de imágenes dentro de Excel).*
6. Accede al sistema en:
   `http://localhost/PROG_WEB_AVANZADO/sistem/`

---

## 3. Credenciales de Prueba

| Rol | Usuario | Contraseña | Alcance en datos de prueba |
|---|---|---|---|
| **Administrador (Director)** | `director` | `Admin123*` | Acceso total institucional |
| **Docente Titular 1° A** | `docente1` | `Admin123*` | 5 alumnos en `1° Grado "A"` (Ciclo `2026-2027`) |
| **Docente Titular 2° A** | `docente2` | `Admin123*` | 5 alumnos en `2° Grado "A"` (Ciclo `2026-2027`) |
| **Docente Titular 3° A** | `docente3` | `Admin123*` | 5 alumnos en `3° Grado "A"` (Ciclo `2026-2027`) |

---

## 4. Reglas de Negocio Implementadas (PHP + MySQL)

- **RN-01:** CURP única de 18 caracteres con formato oficial RENAPO (`UNIQUE(curp)` + `Validator::isValidCurp()`).
- **RN-02:** Alta de alumnos solicita únicamente CURP, nombre y apellidos; alta de docentes únicamente nombres y apellidos.
- **RN-03:** Un docente solo puede tener un grupo titular activo por ciclo, y un grupo solo un docente titular activo por ciclo (`uq_asignacion_docente_ciclo`, `uq_asignacion_grupo_ciclo` + validación previa `HTTP 409`).
- **RN-04:** Un alumno solo puede estar inscrito en un grado, grupo y ciclo escolar a la vez (`UNIQUE(id_alumno, id_ciclo)` + validación `HTTP 409`).
- **RN-05:** Toda materia pertenece a un grado académico específico (`materias.id_grado` y validación en actividades/sábana).
- **RN-06:** Permisos estrictos por rol (`ADMIN` vs `DOCENTE`) verificados en cada controlador.
- **RN-07:** El pase de lista docente solo admite la fecha actual del servidor (`date('Y-m-d')`) y queda bloqueado inmediatamente tras guardarse (`HTTP 409` en reintentos).
- **RN-08:** Solo el administrador puede justificar faltas (`HTTP 403` para docentes).
- **RN-09:** El docente solo puede crear/editar actividades y capturar calificaciones dentro de períodos de evaluación activos y vigentes (`CURDATE() BETWEEN fecha_inicio AND fecha_fin`).
- **RN-10:** Solo el administrador puede registrar incidencias en modalidades `ALUMNO_DOCENTE` o `ALUMNO_ALUMNO`.

---

## 5. Guía de Verificación de las 17 Pruebas Obligatorias (Local en XAMPP)

Abre `http://localhost/PROG_WEB_AVANZADO/sistem/` y la pestaña **Network / Red** de DevTools para inspeccionar también las respuestas JSON `{success, message, data}`:

1. **Inicio y cierre de sesión:** Inicia sesión con `director` / `Admin123*`, verifica redirección al Dashboard y cierra sesión desde la barra superior (`api/auth/logout`).
2. **Registro de alumnos:** En **Alumnos → Nuevo Alumno**, verifica que solo solicita CURP (18 chars), nombre y apellidos (RN-02) y registra un alumno válido.
3. **Validación de CURP duplicada:** Intenta registrar otro alumno con `GALJ140315HDFRRL01`; debe devolver `HTTP 409` y alerta SweetAlert2.
4. **Registro de docentes:** En **Docentes y Asignaciones → Nuevo Docente**, registra un docente con nombres y apellidos.
5. **Asignación de grupos (RN-03):** Intenta asignar a `docente1` al grupo `1° B` o a otro docente al grupo `1° A` en `2026-2027`; debe bloquearse con `HTTP 409`. Asigna al docente sin grupo al grupo `1° B`.
6. **Inscripciones (RN-04):** En **Inscripciones**, intenta inscribir nuevamente a un alumno ya inscrito en `2026-2027` (`HTTP 409`), e inscribe al alumno nuevo creado en el paso 2.
7. **Registro de asistencia (RN-07):** Inicia sesión como `docente1` (`Docente123*`), entra a **Pase de Lista Diario**, marca asistencia/falta/retardo para hoy y guarda.
8. **Bloqueo de edición de asistencia:** Recarga **Pase de Lista Diario** y verifica que los radios están deshabilitados y muestra `Lista cerrada y bloqueada`.
9. **Justificación de faltas (RN-08):** Ingresa como `director`, ve a **Asistencias y Excel**, localiza una `FALTA` (por ejemplo `2026-11-27`) y haz clic en **Justificar** ingresando un motivo.
10. **Captura de calificaciones (RF-07):** Como `docente1`, entra a **Sábana de Calificaciones**, selecciona `Español I` + `Trimestre 2`, captura notas de `0` a `10`, observa el cálculo en vivo del promedio y guarda.
11. **Bloqueo fuera de período (RN-09):** En la sábana cambia a `Trimestre 1 (Cerrado)`; verifica que los campos quedan deshabilitados y cualquier POST manual a `api/calificaciones/guardar-sabana` o `api/actividades/store` con período cerrado responde `HTTP 403`.
12. **Generación de boletas PDF (RF-08):** En **Boletas PDF**, abre la boleta de un alumno (como `director` o `docente1`) y confirma el PDF generado por FPDF con CURP, grado, grupo, ciclo, materias, promedios y resultado final.
13. **Importación y exportación Excel (RF-06):** Como `director` en **Asistencias y Excel**, haz clic en **Exportar Excel**, descarga la **Plantilla Excel**, añade una fila válida con una fecha nueva y súbela desde **Importar Excel**.
14. **Estadísticas (RF-01):** Como `director`, abre **Estadísticas** y cambia filtros de ciclo, grado, grupo y período para validar las gráficas **Chart.js** con datos reales.
15. **Registro de incidencias (RF-09, RN-10):** Como `director`, registra una incidencia `ALUMNO_DOCENTE` y otra `ALUMNO_ALUMNO` con acuerdos, compromisos y seguimiento.
16. **Permisos de administrador y docente (RN-06):** Con sesión de `docente1`, intenta navegar directamente a `?route=alumnos/index`, `?route=incidencias/index` o `?route=evaluaciones/periodos`; el servidor debe responder `HTTP 403 Acceso Denegado`.
17. **Respuestas JSON y acceso directo bloqueado:** Verifica en DevTools que todas las llamadas Fetch API devuelven `{success, message, data}`, y que intentar abrir directamente `http://localhost/PROG_WEB_AVANZADO/sistem/config/Database.php` o `database/control_escolar.sql` es denegado con `HTTP 403`.
