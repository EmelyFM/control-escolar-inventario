# Manual de Despliegue — GitHub, Railway (API + MySQL) y Vercel (Angular)

## 1. Preparación en GitHub
1. Verifica que `.gitignore` en la raíz excluye `.env`, `vendor/`, `node_modules/`, `dist/` y `writable/*`.
2. Inicializa/actualiza el repositorio y sube los cambios:
   ```bash
   git status
   git add .
   git commit -m "feat: migración a Angular 19 + CodeIgniter 4 API REST"
   git push origin main
   ```

---

## 2. Backend + MySQL en Railway

### 2.1 Crear Servicio MySQL
1. En tu proyecto de Railway, haz clic en **New -> Database -> Add MySQL**.
2. Importa `database/control_escolar.sql` usando la cadena de conexión pública de Railway (`MYSQL_PUBLIC_URL`):
   ```bash
   mysql -h <HOST_PUBLICO> -P <PUERTO> -u root -p<PASSWORD> railway < database/control_escolar.sql
   ```
   *(Nota: Si el script contiene `CREATE DATABASE sistema_esc; USE sistema_esc;`, asegúrate de que coincida con `MYSQLDATABASE` o importa directamente sobre la base creada en Railway).*

### 2.2 Crear Servicio Backend (CodeIgniter 4)
1. Haz clic en **New -> GitHub Repo** y selecciona este repositorio.
2. En **Settings -> Service -> Root Directory**, establece:
   `backend/control-escolar-api`
3. Railway detectará `nixpacks.toml` y `Procfile` (`php -S 0.0.0.0:$PORT -t public`).
4. En **Variables**, configura:
   * `CI_ENVIRONMENT` = `production`
   * `app.baseURL` = `https://<tu-backend>.up.railway.app/`
   * `app.appTimezone` = `America/Mexico_City`
   * `MYSQLHOST` = `${{MySQL.MYSQLHOST}}` *(conexión privada interna)*
   * `MYSQLPORT` = `${{MySQL.MYSQLPORT}}`
   * `MYSQLDATABASE` = `sistema_esc` *(o `${{MySQL.MYSQLDATABASE}}`)*
   * `MYSQLUSER` = `${{MySQL.MYSQLUSER}}`
   * `MYSQLPASSWORD` = `${{MySQL.MYSQLPASSWORD}}`
   * `JWT_SECRET` = `<clave aleatoria de 64 caracteres>`
   * `JWT_ACCESS_TTL` = `900`
   * `JWT_REFRESH_TTL` = `28800`
   * `CORS_ALLOWED_ORIGINS` = `https://<tu-frontend>.vercel.app`
   * `COOKIE_SECURE` = `true`
   * `COOKIE_SAMESITE` = `None`
   * `MIN_PASSING_GRADE` = `6.0`
5. Genera el dominio público en **Settings -> Networking -> Generate Domain** y verifica `https://<tu-backend>.up.railway.app/api/v1/health`.

---

## 3. Frontend Angular en Vercel
1. Actualiza `frontend/control-escolar-angular/src/environments/environment.ts` con la URL pública de Railway:
   ```ts
   export const environment = {
     production: true,
     apiUrl: 'https://<tu-backend>.up.railway.app/api/v1'
   };
   ```
2. En Vercel, importa el repositorio de GitHub:
   * **Root Directory:** `frontend/control-escolar-angular`
   * **Framework Preset:** Angular
   * **Build Command:** `npm run build`
   * **Output Directory:** `dist/control-escolar-angular/browser`
3. El archivo `vercel.json` incluido maneja automáticamente las rutas de Angular Router (`/(.*) -> /index.html`).
4. Una vez desplegado, copia la URL asignada por Vercel (`https://<tu-frontend>.vercel.app`) y verifica que coincida exactamente con `CORS_ALLOWED_ORIGINS` en Railway.

---

## 4. Verificación en Producción
1. Accede a `https://<tu-frontend>.vercel.app`.
2. Inicia sesión con usuario administrador y docente.
3. Verifica en DevTools (Red) que:
   * `POST /api/v1/auth/login` responde `200` y establece la cookie `TELESEC_REFRESH` (`HttpOnly`, `Secure`, `SameSite=None`).
   * Las peticiones posteriores envían `Authorization: Bearer <token>`.
   * La recarga de página (F5) restaura la sesión vía `POST /api/v1/auth/refresh` sin almacenar tokens en `localStorage`.
