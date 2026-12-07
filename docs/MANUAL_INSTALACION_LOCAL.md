# Manual de Instalación Local — Sistema de Control Escolar

## 1. Requisitos Previos
* **PHP:** 8.2 o superior (con extensiones `mysqli`, `mbstring`, `intl`, `zip`, `gd` opcional).
* **Composer:** 2.x.
* **MySQL / MariaDB:** 8.0+ o MariaDB 10.11+ (XAMPP).
* **Node.js:** 20+ y **npm:** 10+.
* **Angular CLI:** `@angular/cli@19` (o usar `npx ng`).

---

## 2. Base de Datos (`database/control_escolar.sql`)
1. Inicia **MySQL** en XAMPP (puerto configurado: `3307`).
2. Importa el archivo `database/control_escolar.sql` desde phpMyAdmin o consola:
   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root -P 3307 < database\control_escolar.sql
   ```
3. Verifica que la base de datos `sistema_esc` contiene las 15 tablas y sus datos iniciales.

---

## 3. Backend (`backend/control-escolar-api`)
1. Ingresa al directorio del backend:
   ```bash
   cd backend/control-escolar-api
   ```
2. Instala las dependencias de Composer (si no existen):
   ```bash
   composer install
   ```
3. Copia `.env.example` a `.env` y ajusta tus credenciales locales:
   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'
   app.appTimezone = 'America/Mexico_City'

   database.default.hostname = 127.0.0.1
   database.default.database = sistema_esc
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   database.default.port = 3307

   JWT_SECRET = 'clave_local_segura_de_al_menos_32_caracteres'
   CORS_ALLOWED_ORIGINS = 'http://localhost:4200'
   COOKIE_SECURE = false
   COOKIE_SAMESITE = 'Lax'
   ```
4. Levanta el servidor API local en el puerto `8080`:
   ```bash
   php spark serve --port 8080
   ```
5. Verifica en navegador o curl: `http://localhost:8080/api/v1/health` debe devolver `{"success":true,"data":{"db":true}}`.

---

## 4. Frontend (`frontend/control-escolar-angular`)
1. Ingresa al directorio del frontend:
   ```bash
   cd frontend/control-escolar-angular
   ```
2. Instala las dependencias npm:
   ```bash
   npm install
   ```
3. Verifica que `src/environments/environment.development.ts` apunte a `http://localhost:8080/api/v1`.
4. Inicia el servidor de desarrollo Angular:
   ```bash
   npm start
   ```
5. Abre `http://localhost:4200` en tu navegador.
