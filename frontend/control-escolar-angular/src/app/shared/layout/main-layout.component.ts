import { CommonModule } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-main-layout',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="d-flex min-vh-100">
      <!-- Sidebar Desktop / Colapsable móvil -->
      <aside
        class="app-sidebar d-flex flex-column p-2"
        [class.d-none]="!sidebarOpen()"
        [class.d-lg-flex]="true"
      >
        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-white border-opacity-25">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-mortarboard-fill fs-5 text-warning"></i>
            <div>
              <div class="fw-bold lh-1 small">Sistema Control Escolar</div>
              <small class="text-white-50" style="font-size: 0.72rem;">Telesecundaria</small>
            </div>
          </div>
          <button class="btn btn-sm btn-outline-light d-lg-none" (click)="sidebarOpen.set(false)">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <nav class="nav flex-column flex-grow-1">
          <a class="nav-link" routerLink="/dashboard" routerLinkActive="active" (click)="closeMobile()">
            <i class="bi bi-speedometer2"></i> Panel Principal
          </a>

          @if (auth.isAdmin()) {
            <button type="button" class="sidebar-section-btn mt-1" (click)="secCatalogos.set(!secCatalogos())">
              <span>Catálogos</span>
              <i class="bi" [class.bi-chevron-down]="secCatalogos()" [class.bi-chevron-right]="!secCatalogos()"></i>
            </button>
            @if (secCatalogos()) {
              <a class="nav-link" routerLink="/ciclos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-calendar3"></i> Ciclos Escolares
              </a>
              <a class="nav-link" routerLink="/grados" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-layers"></i> Grados
              </a>
              <a class="nav-link" routerLink="/grupos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-collection"></i> Grupos
              </a>
              <a class="nav-link" routerLink="/materias" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-book"></i> Materias
              </a>
            }

            <button type="button" class="sidebar-section-btn mt-1" (click)="secEscolar.set(!secEscolar())">
              <span>Escolar</span>
              <i class="bi" [class.bi-chevron-down]="secEscolar()" [class.bi-chevron-right]="!secEscolar()"></i>
            </button>
            @if (secEscolar()) {
              <a class="nav-link" routerLink="/alumnos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-people"></i> Alumnos
              </a>
              <a class="nav-link" routerLink="/docentes" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-person-badge"></i> Docentes y Grupos
              </a>
              <a class="nav-link" routerLink="/inscripciones" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-card-checklist"></i> Inscripciones
              </a>
              <a class="nav-link" routerLink="/asistencias" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-calendar-check"></i> Asistencias y Excel
              </a>
              <a class="nav-link" routerLink="/evaluaciones/periodos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-calendar-range"></i> Períodos
              </a>
              <a class="nav-link" routerLink="/calificaciones" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-journal-check"></i> Calificaciones
              </a>
              <a class="nav-link" routerLink="/reportes/boletas" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-file-earmark-pdf"></i> Boletas PDF
              </a>
              <a class="nav-link" routerLink="/reportes/estadisticas" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-bar-chart-line"></i> Estadísticas
              </a>
              <a class="nav-link" routerLink="/incidencias" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-exclamation-triangle"></i> Incidencias
              </a>
              <a class="nav-link" routerLink="/docentes/solicitudes-faltas" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-calendar-x"></i> Faltas de Docentes
              </a>
            }

            <button type="button" class="sidebar-section-btn mt-1" (click)="secInventario.set(!secInventario())">
              <span>INVENTARIO ESCOLAR</span>
              <i class="bi" [class.bi-chevron-down]="secInventario()" [class.bi-chevron-right]="!secInventario()"></i>
            </button>
            @if (secInventario()) {
              <a class="nav-link" routerLink="/inventario/dashboard" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-pie-chart"></i> Dashboard de inventario
              </a>
              <a class="nav-link" routerLink="/inventario/productos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-box-seam"></i> Productos
              </a>
              <a class="nav-link" routerLink="/inventario/categorias" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-tags"></i> Categorías
              </a>
              <a class="nav-link" routerLink="/inventario/ubicaciones" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-geo-alt"></i> Ubicaciones
              </a>
              <a class="nav-link" routerLink="/inventario/responsables" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-person-check"></i> Responsables
              </a>
              <a class="nav-link" routerLink="/inventario/asignaciones" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-person-lines-fill"></i> Asignaciones
              </a>
              <a class="nav-link" routerLink="/inventario/movimientos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-arrow-left-right"></i> Movimientos
              </a>
              <a class="nav-link" routerLink="/inventario/mantenimientos" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-tools"></i> Mantenimientos
              </a>
              <a class="nav-link" routerLink="/inventario/bajas" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-archive"></i> Bajas
              </a>
              <a class="nav-link" routerLink="/inventario/reportes" routerLinkActive="active" (click)="closeMobile()">
                <i class="bi bi-file-earmark-spreadsheet"></i> Reportes
              </a>
            }
          }

          @if (auth.isDocente()) {
            <div class="text-uppercase text-white-50 small fw-semibold mt-3 mb-1 px-2">Mi Grupo</div>
            <a class="nav-link" routerLink="/alumnos/mi-grupo" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-people"></i> Mi Lista de Alumnos
            </a>
            <a class="nav-link" routerLink="/asistencias/pase-lista" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-check2-square"></i> Pase de Lista Diario
            </a>
            <a class="nav-link" routerLink="/asistencias" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-calendar-check"></i> Historial Asistencias
            </a>
            <a class="nav-link" routerLink="/evaluaciones/actividades" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-list-task"></i> Actividades
            </a>
            <a class="nav-link" routerLink="/calificaciones" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-journal-check"></i> Sábana Calificaciones
            </a>
            <a class="nav-link" routerLink="/reportes/boletas" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-file-earmark-pdf"></i> Boletas PDF
            </a>
            <a class="nav-link" routerLink="/solicitudes-faltas" routerLinkActive="active" (click)="closeMobile()">
              <i class="bi bi-calendar-x"></i> Solicitud de Faltas
            </a>
          }
        </nav>

        <div class="pt-3 border-top border-white border-opacity-25 small text-white-50">
          <div>{{ auth.user()?.nombre_completo }}</div>
          <span class="badge bg-light text-dark mt-1">{{ auth.user()?.rol }}</span>
        </div>
      </aside>

      <!-- Main content -->
      <div class="flex-grow-1 d-flex flex-column min-w-0">
        <header class="bg-white border-bottom px-3 px-md-4 py-2 d-flex align-items-center justify-content-between shadow-sm">
          <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" (click)="sidebarOpen.set(!sidebarOpen())">
              <i class="bi bi-list fs-5"></i>
            </button>
            <span class="fw-semibold text-secondary d-none d-sm-inline">
              Sistema Control Escolar — Telesecundaria
            </span>
          </div>

          <div class="d-flex align-items-center gap-3">
            @if (auth.user()?.asignacion; as asig) {
              <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                {{ asig.grado_nombre }} "{{ asig.grupo_nombre }}" · {{ asig.ciclo_nombre }}
              </span>
            }
            <button class="btn btn-outline-danger btn-sm" (click)="onLogout()">
              <i class="bi bi-box-arrow-right me-1"></i>Cerrar Sesión
            </button>
          </div>
        </header>

        <main class="flex-grow-1 p-3 p-md-4">
          <router-outlet />
        </main>
      </div>
    </div>
  `,
})
export class MainLayoutComponent {
  readonly auth = inject(AuthService);
  private readonly notify = inject(NotifyService);
  readonly sidebarOpen = signal(false);
  readonly secCatalogos = signal(true);
  readonly secEscolar = signal(true);
  readonly secInventario = signal(true);

  closeMobile(): void {
    this.sidebarOpen.set(false);
  }

  async onLogout(): Promise<void> {
    const ok = await this.notify.confirm('¿Deseas cerrar tu sesión actual?', 'Cerrar sesión', 'Sí, salir');
    if (ok) {
      this.auth.logout(true);
    }
  }
}
