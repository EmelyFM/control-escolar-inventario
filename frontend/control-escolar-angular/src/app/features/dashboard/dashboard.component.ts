import { CommonModule } from '@angular/common';
import { AfterViewInit, Component, ElementRef, OnDestroy, OnInit, ViewChild, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import Chart from 'chart.js/auto';
import { SolicitudFaltaDocente } from '../../core/models/school.model';
import { AuthService } from '../../core/services/auth.service';
import { DashboardService } from '../../core/services/dashboard.service';
import { NotifyService } from '../../core/services/notify.service';
import { SolicitudesFaltasService } from '../../core/services/solicitudes-faltas.service';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h3 class="fw-bold mb-1" style="color: #1B396A;">Panel Principal</h3>
        <p class="text-muted mb-0">Bienvenido, {{ auth.user()?.nombre_completo }}</p>
      </div>
      <div class="d-flex gap-2">
        @if (cicloActivo()) {
          <span class="badge bg-success-subtle text-success-emphasis fs-6 px-3 py-2 border border-success-subtle">
            <i class="bi bi-calendar-check me-1"></i>Ciclo Activo: {{ cicloActivo()?.nombre }}
          </span>
        }
        @if (periodoActivo()) {
          <span class="badge bg-info-subtle text-info-emphasis fs-6 px-3 py-2 border border-info-subtle">
            <i class="bi bi-clock-history me-1"></i>{{ periodoActivo()?.nombre }}
          </span>
        }
      </div>
    </div>

    @if (auth.isAdmin() && solicitudesPendientes().length > 0) {
      <div class="alert alert-warning border-warning shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-bold">
            <i class="bi bi-bell-fill me-1"></i>Solicitudes de faltas de docentes pendientes ({{ solicitudesPendientes().length }})
          </span>
          <a routerLink="/docentes/solicitudes-faltas" class="btn btn-sm btn-outline-dark">Ver todas y exportar</a>
        </div>
        @for (s of solicitudesPendientes(); track s.id_solicitud) {
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-1 border-top border-warning-subtle">
            <span>
              El docente <strong>{{ s.docente_nombre }}</strong> solicitó falta el día <strong>{{ s.fecha_falta }}</strong>
              @if (s.motivo) { — <span class="text-muted">{{ s.motivo }}</span> }
            </span>
            <button class="btn btn-success btn-sm" (click)="confirmarSolicitud(s)">
              <i class="bi bi-check-lg me-1"></i>Confirmar
            </button>
          </div>
        }
      </div>
    }

    @if (auth.isDocente() && misSolicitudes().length > 0) {
      @for (s of misSolicitudes().slice(0, 3); track s.id_solicitud) {
        @if (s.estado === 'ACEPTADA') {
          <div class="alert alert-success d-flex justify-content-between align-items-center py-2 mb-2">
            <span><i class="bi bi-check-circle-fill me-2"></i><strong>{{ s.fecha_falta }}:</strong> Se aceptó su solicitud</span>
            <a routerLink="/solicitudes-faltas" class="btn btn-sm btn-outline-success">Ver solicitudes</a>
          </div>
        } @else if (s.estado === 'PENDIENTE') {
          <div class="alert alert-warning d-flex justify-content-between align-items-center py-2 mb-2">
            <span><i class="bi bi-hourglass-split me-2"></i><strong>{{ s.fecha_falta }}:</strong> Su solicitud está pendiente</span>
            <a routerLink="/solicitudes-faltas" class="btn btn-sm btn-outline-dark">Ver solicitudes</a>
          </div>
        }
      }
    }

    @if (loading()) {
      <div class="text-center py-5">
        <div class="spinner-border text-primary"></div>
        <p class="text-muted mt-2">Cargando indicadores...</p>
      </div>
    } @else if (auth.isAdmin() && resumen()) {
      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl">
          <div class="card card-kpi h-100">
            <div class="card-body">
              <div class="text-muted small">Alumnos Activos</div>
              <div class="fs-2 fw-bold text-primary">{{ resumen().kpis.total_alumnos }}</div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl">
          <div class="card card-kpi h-100" style="border-left-color: #7A1C33;">
            <div class="card-body">
              <div class="text-muted small">Docentes Activos</div>
              <div class="fs-2 fw-bold" style="color: #7A1C33;">{{ resumen().kpis.total_docentes }}</div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl">
          <div class="card card-kpi h-100" style="border-left-color: #0d9488;">
            <div class="card-body">
              <div class="text-muted small">Grupos</div>
              <div class="fs-2 fw-bold text-success">{{ resumen().kpis.total_grupos }}</div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl">
          <div class="card card-kpi h-100" style="border-left-color: #2563eb;">
            <div class="card-body">
              <div class="text-muted small">Inscripciones Activas</div>
              <div class="fs-2 fw-bold text-info">{{ resumen().kpis.total_inscripciones }}</div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-xl">
          <div class="card card-kpi h-100" style="border-left-color: #d97706;">
            <div class="card-body">
              <div class="text-muted small">Incidencias Pendientes</div>
              <div class="fs-2 fw-bold text-warning">{{ resumen().kpis.incidencias_pendientes }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Asistencias del Ciclo Activo</div>
            <div class="card-body">
              <canvas #asistChart style="max-height: 280px;"></canvas>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Aprobación General</div>
            <div class="card-body">
              <canvas #aprobChart style="max-height: 280px;"></canvas>
            </div>
          </div>
        </div>
      </div>
    } @else if (auth.isDocente()) {
      @if (!resumen()?.asignacion) {
        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle me-2"></i>
          Aún no tienes un grupo titular asignado en el ciclo escolar activo.
        </div>
      } @else {
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="card card-kpi h-100">
              <div class="card-body">
                <div class="text-muted small">Mi Grupo Titular</div>
                <div class="fs-4 fw-bold text-primary">
                  {{ resumen().asignacion.grado_nombre }} "{{ resumen().asignacion.grupo_nombre }}"
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card card-kpi h-100" style="border-left-color: #0d9488;">
              <div class="card-body">
                <div class="text-muted small">Alumnos Inscritos</div>
                <div class="fs-2 fw-bold text-success">{{ resumen().total_alumnos }}</div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card card-kpi h-100" style="border-left-color: #7A1C33;">
              <div class="card-body">
                <div class="text-muted small">Pase de Lista de Hoy</div>
                <div class="mt-1">
                  @if (resumen().lista_hoy_guardada) {
                    <span class="badge bg-success fs-6">Guardado y bloqueado</span>
                  } @else {
                    <a routerLink="/asistencias/pase-lista" class="btn btn-sm btn-telesec-accent">
                      Pasar Lista Ahora
                    </a>
                  }
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-header bg-white fw-semibold">Asistencias de Mi Grupo</div>
              <div class="card-body">
                <canvas #asistChart style="max-height: 280px;"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-header bg-white fw-semibold">Aprovechamiento del Grupo</div>
              <div class="card-body">
                <canvas #aprobChart style="max-height: 280px;"></canvas>
              </div>
            </div>
          </div>
        </div>
      }
    }
  `,
})
export class DashboardComponent implements OnInit, AfterViewInit, OnDestroy {
  readonly auth = inject(AuthService);
  private readonly dashboardService = inject(DashboardService);
  private readonly solicitudesService = inject(SolicitudesFaltasService);
  private readonly notify = inject(NotifyService);

  @ViewChild('asistChart') asistCanvas?: ElementRef<HTMLCanvasElement>;
  @ViewChild('aprobChart') aprobCanvas?: ElementRef<HTMLCanvasElement>;

  readonly loading = signal(true);
  readonly resumen = signal<any>(null);
  readonly cicloActivo = signal<any>(null);
  readonly periodoActivo = signal<any>(null);
  readonly solicitudesPendientes = signal<SolicitudFaltaDocente[]>([]);
  readonly misSolicitudes = signal<SolicitudFaltaDocente[]>([]);

  private chartAsist?: Chart<any, any, any>;
  private chartAprob?: Chart<any, any, any>;

  ngOnInit(): void {
    this.dashboardService.getResumen().subscribe({
      next: (res) => {
        this.resumen.set(res.data.resumen);
        this.cicloActivo.set(res.data.cicloActivo);
        this.periodoActivo.set(res.data.periodoActivo);
        this.loading.set(false);
        setTimeout(() => this.renderCharts(), 50);
      },
      error: () => {
        this.loading.set(false);
      },
    });
    this.loadSolicitudes();
  }

  loadSolicitudes(): void {
    if (this.auth.isAdmin()) {
      this.solicitudesService.list({ estado: 'PENDIENTE' }).subscribe({
        next: (r) => this.solicitudesPendientes.set(r.data.items ?? []),
      });
    } else if (this.auth.isDocente()) {
      this.solicitudesService.list().subscribe({
        next: (r) => this.misSolicitudes.set(r.data.items ?? []),
      });
    }
  }

  confirmarSolicitud(s: SolicitudFaltaDocente): void {
    this.solicitudesService.confirmar(s.id_solicitud).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.loadSolicitudes();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al confirmar solicitud.'),
    });
  }

  ngAfterViewInit(): void {
    if (this.resumen()) {
      this.renderCharts();
    }
  }

  ngOnDestroy(): void {
    this.chartAsist?.destroy();
    this.chartAprob?.destroy();
  }

  private renderCharts(): void {
    const data = this.resumen();
    if (!data) return;

    if (this.asistCanvas && data.asistencias) {
      this.chartAsist?.destroy();
      const a = data.asistencias;
      this.chartAsist = new Chart(this.asistCanvas.nativeElement, {
        type: 'doughnut',
        data: {
          labels: ['Asistencias', 'Faltas', 'Retardos', 'Justificadas'],
          datasets: [{
            data: [a.asistencias, a.faltas, a.retardos, a.justificadas],
            backgroundColor: ['#198754', '#dc3545', '#ffc107', '#0dcaf0'],
          }],
        },
      });
    }

    if (this.aprobCanvas && data.estadisticas?.resumen) {
      this.chartAprob?.destroy();
      const r = data.estadisticas.resumen;
      this.chartAprob = new Chart(this.aprobCanvas.nativeElement, {
        type: 'bar',
        data: {
          labels: ['Aprobados', 'Reprobados'],
          datasets: [{
            label: 'Alumnos evaluados',
            data: [r.aprobados ?? 0, r.reprobados ?? 0],
            backgroundColor: ['#1B396A', '#7A1C33'],
          }],
        },
        options: {
          responsive: true,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
      });
    }
  }
}
