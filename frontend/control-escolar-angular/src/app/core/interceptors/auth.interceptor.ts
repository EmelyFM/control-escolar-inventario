import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, switchMap, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';
import { NotifyService } from '../services/notify.service';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const router = inject(Router);
  const notify = inject(NotifyService);

  const isAuthEndpoint =
    req.url.includes('/auth/login') ||
    req.url.includes('/auth/refresh') ||
    req.url.includes('/auth/logout');

  const token = auth.getAccessToken();
  const cloned = req.clone({
    withCredentials: true,
    setHeaders: token && !isAuthEndpoint ? { Authorization: `Bearer ${token}` } : {},
  });

  return next(cloned).pipe(
    catchError((err: HttpErrorResponse) => {
      if (err.status === 401 && !isAuthEndpoint) {
        return auth.tryRestoreSession().pipe(
          switchMap((restored) => {
            if (restored) {
              const newToken = auth.getAccessToken();
              const retryReq = req.clone({
                withCredentials: true,
                setHeaders: newToken ? { Authorization: `Bearer ${newToken}` } : {},
              });
              return next(retryReq);
            }
            auth.clearSession();
            router.navigate(['/login']);
            return throwError(() => err);
          })
        );
      }

      if (err.status === 403 && !isAuthEndpoint) {
        const msg = err.error?.message || 'No cuentas con permisos suficientes para esta acción.';
        notify.error(msg, 'Acceso denegado');
      }

      return throwError(() => err);
    })
  );
};
