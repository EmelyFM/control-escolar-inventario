# Manual de Instalación, Uso y Pruebas — Módulo Inventario Escolar

## 1. Instalación y Migración
1. **Base de datos MySQL (`sistema_esc`):**
   - Instalación nueva: importa [control_escolar.sql](file:///c:/xampp/htdocs/Servicio/ControlEscolar/database/control_escolar.sql) (incluye las 9 tablas `inventario_*` y las 9 categorías iniciales).
   - Base de datos existente: ejecuta la migración de CodeIgniter 4:
     ```powershell
     cd backend/control-escolar-api
     php spark migrate --all
     ```
     O importa [inventario_escolar.sql](file:///c:/xampp/htdocs/Servicio/ControlEscolar/database/inventario_escolar.sql).
2. **Backend CodeIgniter 4:**
   ```powershell
   cd backend/control-escolar-api
   copy .env.example .env
   composer install --no-interaction --ignore-platform-req=ext-gd
   php spark serve --port 8080
   ```
3. **Frontend Angular 19:**
   ```powershell
   cd frontend/control-escolar-angular
   npm install
   npm start
   ```
   Accede en `http://localhost:4200`.

---

## 2. Manual de Uso (Exclusivo Director / `ADMIN`)
El menú **INVENTARIO ESCOLAR** aparece únicamente cuando el usuario autenticado tiene rol `ADMIN`. Los usuarios `DOCENTE` no ven el menú y reciben redirección al intentar entrar por URL, además de `HTTP 403` en todos los endpoints `/api/v1/inventario/*`.

1. **Dashboard de inventario:** Muestra KPIs (totales, activos, inactivos, en reparación, dados de baja, extraviados), gráficas Chart.js por categoría y edificio, y últimos movimientos.
2. **Catálogos previos:** Configura **Categorías**, **Ubicaciones** (edificio, piso, área, aula/lab/oficina/almacén) y **Responsables** (sin otorgarles acceso al sistema).
3. **Productos:** Registra cada bien físico de forma individual. El código `ESC-000001` se genera automáticamente en el servidor y es inmutable. Puedes adjuntar fotografía (`JPG/PNG/WEBP`).
4. **Asignaciones y Movimientos:** Asigna responsables activos (RN-INV-08), registra entradas, salidas, cambios de ubicación, transferencias o devoluciones conservando el historial inmutable.
5. **Mantenimientos:** Registra reparaciones preventivas o correctivas con costos y seguimiento de estado (`PENDIENTE`, `EN_PROCESO`, `FINALIZADO`, `CANCELADO`).
6. **Bajas:** Da de baja definitiva sin eliminar el registro físico de MySQL (RN-INV-04), conservando su historial y código.
7. **Reportes:** Genera los 10 reportes filtrados en **PDF** (con encabezado institucional y espacio para firmas del Director y Responsable) y **Excel (.xlsx)**.

---

## 3. Pruebas Ejecutadas y Resultados
- **Compilación Angular 19 (`npx ng build --configuration development`):** Exitosa, 0 errores.
- **Sintaxis PHP (`php -l`):** Exitosa en los 25 archivos nuevos (modelos, servicios, controladores y migración).
- **Migración CI4 (`php spark migrate --all`):** Exitosa sobre MySQL `sistema_esc` (puerto `3307`).
- **Pruebas de integración API REST (17 escenarios):**
  - Bloqueo `HTTP 401` sin token JWT.
  - Bloqueo `HTTP 403` para rol `DOCENTE` en los 19 endpoints de inventario probados (`GET`/`POST`).
  - Generación automática de códigos únicos `ESC-000001`, `ESC-000002` e inmutabilidad al editar.
  - Bloqueo `HTTP 409` al asignar a responsable `INACTIVO` (RN-INV-08).
  - Registro de movimientos, mantenimientos y baja definitiva con bloqueo `HTTP 409` en movimientos posteriores (RN-INV-09).
  - Generación válida de archivos **PDF** (`%PDF-`) y **Excel** (`PK` `.xlsx`).
  - Bitácora de auditoría y conservación íntegra de módulos originales (`/alumnos`, `/docentes`, `/dashboard/resumen`).
