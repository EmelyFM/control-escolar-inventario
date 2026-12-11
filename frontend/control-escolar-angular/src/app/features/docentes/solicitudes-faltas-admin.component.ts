import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Docente, SolicitudFaltaDocente } from '../../core/models/school.model';
import { DocentesService } from '../../core/services/docentes.service';
import { NotifyService } from '../../core/services/notify.service';
import { SolicitudesFaltasService } from '../../core/services/solicitudes-faltas.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-solicitudes-faltas-admin',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h4 class="fw-bold mb-0" style="color: #1B396A;">Solicitudes de Faltas de Docentes</h4>
        <small class="text-muted">Revisa, confirma y exporta en PDF o Excel con cuadros de firma</small>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-danger btn-sm" (click)="exportarPdf()">
          <i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF
        </button>
        <button class="btn btn-success btn-sm" (click)="exportarExcel()">
          <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel
        </button>
      </div>
    </div>

    @if (pendientes().length > 0) {
      <div class="alert alert-warning border-warning shadow-sm mb-3">
        <div class="fw-bold mb-2">
          <i class="bi bi-bell-fill me-1"></i>Solicitudes pendientes de confirmación ({{ pendientes().length }})
        </div>
        @for (p of pendientes(); track p.id_solicitud) {
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-1 border-top border-warning-subtle">
            <span>
              El docente <strong>{{ p.docente_nombre }}</strong> solicitó falta el día <strong>{{ p.fecha_falta }}</strong>
              @if (p.motivo) { — <span class="text-muted">{{ p.motivo }}</span> }
            </span>
            <button class="btn btn-success btn-sm" (click)="confirmar(p)">
              <i class="bi bi-check-lg me-1"></i>Confirmar
            </button>
          </div>
        }
      </div>
    }

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small mb-1">Docente</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_docente" (ngModelChange)="load()">
            <option value="">Todos</option>
            @for (d of docentes(); track d.id_docente) {
              <option [value]="d.id_docente">{{ d.nombre }} {{ d.apellido_paterno }} {{ d.apellido_materno }}</option>
            }
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-1">Estado</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.estado" (ngModelChange)="load()">
            <option value="">Todos</option>
            <option value="PENDIENTE">PENDIENTE</option>
            <option value="ACEPTADA">ACEPTADA</option>
            <option value="RECHAZADA">RECHAZADA</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-1">Desde</label>
          <input type="date" class="form-control form-control-sm" [(ngModel)]="filtros.fecha_inicio" (ngModelChange)="load()" />
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-1">Hasta</label>
          <input type="date" class="form-control form-control-sm" [(ngModel)]="filtros.fecha_fin" (ngModelChange)="load()" />
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Docente</th>
              <th>Fecha Solicitada</th>
              <th>Motivo</th>
              <th>Estado</th>
              <th>Respuesta</th>
              <th>Confirmado Por</th>
              <th class="text-end">Acción</th>
            </tr>
          </thead>
          <tbody>
            @for (s of items(); track s.id_solicitud) {
              <tr>
                <td class="fw-semibold">{{ s.docente_nombre }}</td>
                <td>{{ s.fecha_falta }}</td>
                <td class="small">{{ s.motivo || '-' }}</td>
                <td>
                  <span
                    class="badge"
                    [class.bg-warning]="s.estado === 'PENDIENTE'"
                    [class.text-dark]="s.estado === 'PENDIENTE'"
                    [class.bg-success]="s.estado === 'ACEPTADA'"
                    [class.bg-danger]="s.estado === 'RECHAZADA'"
                  >
                    {{ s.estado }}
                  </span>
                </td>
                <td class="small">{{ s.mensaje_respuesta || '-' }}</td>
                <td class="small">{{ s.confirmado_por_nombre || '-' }}</td>
                <td class="text-end text-nowrap">
                  @if (s.estado === 'PENDIENTE') {
                    <button class="btn btn-success btn-sm me-1" (click)="confirmar(s)">
                      <i class="bi bi-check-circle me-1"></i>Confirmar
                    </button>
                    <button class="btn btn-outline-danger btn-sm" (click)="rechazar(s)">
                      <i class="bi bi-x-circle"></i>
                    </button>
                  } @else {
                    <span class="text-muted small">{{ s.fecha_confirmacion || '-' }}</span>
                  }
                </td>
              </tr>
            } @empty {
              <tr><td colspan="7" class="text-center text-muted py-4">No hay solicitudes registradas.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class SolicitudesFaltasAdminComponent implements OnInit {
  private readonly service = inject(SolicitudesFaltasService);
  private readonly docentesService = inject(DocentesService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<SolicitudFaltaDocente[]>([]);
  readonly docentes = signal<Docente[]>([]);
  readonly pendientes = computed(() => this.items().filter((i) => i.estado === 'PENDIENTE'));

  filtros = { id_docente: '', estado: '', fecha_inicio: '', fecha_fin: '' };

  ngOnInit(): void {
    this.docentesService.list().subscribe({ next: (r) => this.docentes.set(r.data.items ?? []) });
    this.load();
  }

  load(): void {
    this.service.list(this.filtros).subscribe({
      next: (res) => this.items.set(res.data.items ?? []),
    });
  }

  async confirmar(s: SolicitudFaltaDocente): Promise<void> {
    const ok = await this.notify.confirm(
      `¿Confirmar la solicitud de falta de ${s.docente_nombre} para el día ${s.fecha_falta}?`,
      'Confirmar solicitud',
      'Sí, confirmar'
    );
    if (!ok) return;

    this.service.confirmar(s.id_solicitud).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al confirmar.'),
    });
  }

  async rechazar(s: SolicitudFaltaDocente): Promise<void> {
    const ok = await this.notify.confirm(
      `¿Rechazar la solicitud de falta de ${s.docente_nombre} para el día ${s.fecha_falta}?`,
      'Rechazar solicitud',
      'Sí, rechazar'
    );
    if (!ok) return;

    this.service.rechazar(s.id_solicitud).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al rechazar.'),
    });
  }

  exportarPdf(): void {
    this.service.exportarPdf(this.filtros).subscribe({
      next: (blob) => triggerBlobDownload(blob, 'solicitudes_faltas_docentes.pdf', true),
      error: () => this.notify.error('No se pudo exportar el PDF.'),
    });
  }

  exportarExcel(): void {
    this.service.exportarExcel(this.filtros).subscribe({
      next: (blob) => triggerBlobDownload(blob, 'solicitudes_faltas_docentes.xlsx', false),
      error: () => this.notify.error('No se pudo exportar el Excel.'),
    });
  }
}
