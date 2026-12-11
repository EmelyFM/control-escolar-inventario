import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { SolicitudFaltaDocente } from '../../core/models/school.model';
import { NotifyService } from '../../core/services/notify.service';
import { SolicitudesFaltasService } from '../../core/services/solicitudes-faltas.service';

@Component({
  selector: 'app-solicitudes-faltas-docente',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h4 class="fw-bold mb-0" style="color: #1B396A;">Solicitud de Faltas</h4>
        <small class="text-muted">Registra tu fecha de falta para el presente año ({{ anioActual }})</small>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Nueva Solicitud de Falta ({{ anioActual }})</div>
      <div class="card-body row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label small">Fecha de la falta *</label>
          <input
            type="date"
            class="form-control"
            [(ngModel)]="fechaFalta"
            [min]="anioActual + '-01-01'"
            [max]="anioActual + '-12-31'"
          />
        </div>
        <div class="col-md-7">
          <label class="form-label small">Motivo / Observación (opcional)</label>
          <input class="form-control" [(ngModel)]="motivo" maxlength="255" placeholder="Ej. Trámite personal o cita médica" />
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" [disabled]="saving()" (click)="enviar()">
            <i class="bi bi-send me-1"></i>{{ saving() ? 'Enviando...' : 'Solicitar' }}
          </button>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Mis Solicitudes Registradas</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Fecha de Falta</th>
              <th>Motivo</th>
              <th>Estado</th>
              <th>Mensaje</th>
              <th>Fecha de Confirmación</th>
            </tr>
          </thead>
          <tbody>
            @for (s of items(); track s.id_solicitud) {
              <tr>
                <td class="fw-semibold">{{ s.fecha_falta }}</td>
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
                <td>
                  @if (s.estado === 'PENDIENTE') {
                    <span class="text-warning-emphasis fw-semibold">Su solicitud está pendiente</span>
                  } @else if (s.estado === 'ACEPTADA') {
                    <span class="text-success fw-semibold">
                      <i class="bi bi-check-circle-fill me-1"></i>Se aceptó su solicitud
                    </span>
                  } @else {
                    <span class="text-danger">{{ s.mensaje_respuesta || 'Solicitud rechazada' }}</span>
                  }
                </td>
                <td class="small">{{ s.fecha_confirmacion || '-' }}</td>
              </tr>
            } @empty {
              <tr>
                <td colspan="5" class="text-center text-muted py-4">No has registrado solicitudes de faltas.</td>
              </tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class SolicitudesFaltasDocenteComponent implements OnInit {
  private readonly service = inject(SolicitudesFaltasService);
  private readonly notify = inject(NotifyService);

  readonly anioActual = new Date().getFullYear();
  readonly items = signal<SolicitudFaltaDocente[]>([]);
  readonly saving = signal(false);

  fechaFalta = new Date().toISOString().slice(0, 10);
  motivo = '';

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.service.list().subscribe({
      next: (res) => this.items.set(res.data.items ?? []),
    });
  }

  enviar(): void {
    if (!this.fechaFalta) {
      this.notify.warning('Selecciona la fecha de la falta.');
      return;
    }
    if (!this.fechaFalta.startsWith(`${this.anioActual}-`)) {
      this.notify.warning(`La fecha de la falta debe pertenecer al año ${this.anioActual}.`);
      return;
    }

    this.saving.set(true);
    this.service.create({ fecha_falta: this.fechaFalta, motivo: this.motivo.trim() }).subscribe({
      next: (res) => {
        this.saving.set(false);
        this.motivo = '';
        this.notify.success(res.message, 'Solicitud enviada');
        this.load();
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err?.error?.message ?? 'No se pudo registrar la solicitud.');
      },
    });
  }
}
