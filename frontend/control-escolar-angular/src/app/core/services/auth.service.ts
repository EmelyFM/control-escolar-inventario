import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, map, of, shareReplay, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { AuthTokenResponse, AuthUser, UserRole } from '../models/auth.model';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly apiUrl = environment.apiUrl;

  /** Access token almacenado únicamente en memoria (nunca en localStorage). */
  private accessToken: string | null = null;
  private refreshInFlight$: Observable<boolean> | null = null;

  private readonly _user = signal<AuthUser | null>(null);
  private readonly _initialized = signal<boolean>(false);

  readonly user = this._user.asReadonly();
  readonly initialized = this._initialized.asReadonly();
  readonly isAuthenticated = computed(() => this._user() !== null && this.accessToken !== null);
  readonly isAdmin = computed(() => this._user()?.rol === 'ADMIN');
  readonly isDocente = computed(() => this._user()?.rol === 'DOCENTE');

  getAccessToken(): string | null {
    return this.accessToken;
  }

  hasRole(roles: UserRole | UserRole[]): boolean {
    const current = this._user()?.rol;
    if (!current) return false;
    const allowed = Array.isArray(roles) ? roles : [roles];
    return allowed.includes(current);
  }

  login(username: string, password: string): Observable<AuthUser> {
    return this.http
      .post<ApiResponse<AuthTokenResponse>>(
        `${this.apiUrl}/auth/login`,
        { username, password },
        { withCredentials: true }
      )
      .pipe(
        tap((res) => {
          this.accessToken = res.data.access_token;
          this._user.set(res.data.user);
          this._initialized.set(true);
        }),
        map((res) => res.data.user)
      );
  }

  tryRestoreSession(): Observable<boolean> {
    if (this.accessToken && this._user()) {
      this._initialized.set(true);
      return of(true);
    }

    if (this.refreshInFlight$) {
      return this.refreshInFlight$;
    }

    this.refreshInFlight$ = this.http
      .post<ApiResponse<AuthTokenResponse>>(
        `${this.apiUrl}/auth/refresh`,
        {},
        { withCredentials: true }
      )
      .pipe(
        tap((res) => {
          this.accessToken = res.data.access_token;
          this._user.set(res.data.user);
          this._initialized.set(true);
          this.refreshInFlight$ = null;
        }),
        map(() => true),
        catchError(() => {
          this.clearSession();
          this._initialized.set(true);
          this.refreshInFlight$ = null;
          return of(false);
        }),
        shareReplay(1)
      );

    return this.refreshInFlight$;
  }

  logout(redirect = true): void {
    this.http
      .post(`${this.apiUrl}/auth/logout`, {}, { withCredentials: true })
      .pipe(catchError(() => of(null)))
      .subscribe(() => {
        this.clearSession();
        if (redirect) {
          this.router.navigate(['/login']);
        }
      });
  }

  clearSession(): void {
    this.accessToken = null;
    this._user.set(null);
  }
}
