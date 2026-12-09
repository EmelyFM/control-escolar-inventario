import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: linear-gradient(135deg, #1B396A 0%, #7A1C33 100%);">
      <div class="card shadow-lg border-0" style="max-width: 430px; width: 100%; border-radius: 1rem;">
        <div class="card-body p-4 p-md-5">
          <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-telesec-primary mb-3" style="width: 64px; height: 64px;">
              <i class="bi bi-mortarboard-fill fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1" style="color: #1B396A;">Sistema Control Escolar</h4>
            <p class="text-muted small mb-0">Escuela Telesecundaria — Acceso al Sistema</p>
          </div>

          <form [formGroup]="form" (ngSubmit)="onSubmit()">
            <div class="mb-3">
              <label class="form-label fw-semibold">Usuario</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input
                  type="text"
                  class="form-control"
                  formControlName="username"
                  placeholder="Ingresa tu usuario"
                  autocomplete="username"
                />
              </div>
              @if (form.controls.username.touched && form.controls.username.invalid) {
                <div class="text-danger small mt-1">El usuario es obligatorio.</div>
              }
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold">Contraseña</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input
                  [type]="showPassword() ? 'text' : 'password'"
                  class="form-control"
                  formControlName="password"
                  placeholder="••••••••"
                  autocomplete="current-password"
                />
                <button
                  type="button"
                  class="btn btn-outline-secondary"
                  (click)="showPassword.set(!showPassword())"
                >
                  <i class="bi" [class.bi-eye]="!showPassword()" [class.bi-eye-slash]="showPassword()"></i>
                </button>
              </div>
              @if (form.controls.password.touched && form.controls.password.invalid) {
                <div class="text-danger small mt-1">La contraseña es obligatoria.</div>
              }
            </div>

            <button type="submit" class="btn btn-telesec w-100 py-2 fw-semibold" [disabled]="loading()">
              @if (loading()) {
                <span class="spinner-border spinner-border-sm me-2"></span>Verificando...
              } @else {
                <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
              }
            </button>
          </form>
        </div>
      </div>
    </div>
  `,
})
export class LoginComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly notify = inject(NotifyService);

  readonly loading = signal(false);
  readonly showPassword = signal(false);

  readonly form = this.fb.nonNullable.group({
    username: ['', [Validators.required]],
    password: ['', [Validators.required]],
  });

  onSubmit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const { username, password } = this.form.getRawValue();
    this.loading.set(true);

    this.auth.login(username.trim(), password).subscribe({
      next: () => {
        this.loading.set(false);
        this.router.navigate(['/dashboard']);
      },
      error: (err) => {
        this.loading.set(false);
        const msg = err.error?.message || 'Usuario o contraseña incorrectos.';
        this.notify.error(msg, 'Acceso denegado');
      },
    });
  }
}
