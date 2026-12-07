import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { AsistenciasService } from '../../core/services/asistencias.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-pase-lista',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h4 class="fw-bold mb-0" style="color: #1B396A;">Pase de Lista Diario (RN-07)</h4>
        @if (asignacion()) {
          <small class="text-muted">
            {{ asignacion().grado_nombre }} "{{ asignacion().grupo_nombre }}" · Fecha del servidor: <strong>{{ fechaServidor() }}</strong>
          </small>
        }
      </div>
      @if (bloqueada()) {
        <span class="badge bg-success fs-6 px-3 py-2">
          <i class="bi bi-lock-fill me-1"></i>Lista cerrada y bloqueada
        </span>
      }
    </div>

    @if (!asignacion()) {
      <div class="alert alert-warning">No tienes un grupo titular asignado en el ciclo escolar activo.</div>
    } @else {
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>N°</th>
                <th>CURP</th>
                <th>Alumno</th>
                <th class="text-center">Asistencia</th>
                <th class="text-center">Falta</th>
                <th class="text-center">Retardo</th>
              </tr>
            </thead>
            <tbody>
              @for (al of alumnos(); track al.id_inscripcion; let i = $index) {
                <tr>
                  <td>{{ i + 1 }}</td>
                  <td class="font-monospace small">{{ al.curp }}</td>
                  <td>{{ al.alumno_nombre }}</td>
                  <td class="text-center">
                    <input type="radio" class="form-check-input"
                      [name]="'asist_' + al.id_inscripcion"
                      value="ASISTENCIA"
                      [(ngModel)]="estados[al.id_inscripcion]"
                      [disabled]="bloqueada()" />
                  </td>
                  <td class="text-center">
                    <input type="radio" class="form-check-input"
                      [name]="'asist_' + al.id_inscripcion"
                      value="FALTA"
                      [(ngModel)]="estados[al.id_inscripcion]"
                      [disabled]="bloqueada()" />
                  </td>
                  <td class="text-center">
                    <input type="radio" class="form-check-input"
                      [name]="'asist_' + al.id_inscripcion"
                      value="RETARDO"
                      [(ngModel)]="estados[al.id_inscripcion]"
                      [disabled]="bloqueada()" />
                  </td>
                </tr>
              } @empty {
                <tr><td colspan="6" class="text-center text-muted py-4">Sin alumnos inscritos.</td></tr>
              }
            </tbody>
          </table>
        </div>

        @if (!bloqueada() && alumnos().length > 0) {
          <div class="card-footer bg-white text-end">
            <button class="btn btn-telesec" (click)="guardar()">
              <i class="bi bi-check2-circle me-1"></i>Guardar y Bloquear Lista de Hoy
            </button>
          </div>
        }
      </div>
    }
  `,
})
export class PaseListaComponent implements OnInit {
  private readonly asistencias = inject(AsistenciasService);
  private readonly notify = inject(NotifyService);

  readonly fechaServidor = signal('');
  readonly asignacion = signal<any>(null);
  readonly bloqueada = signal(false);
  readonly alumnos = signal<any[]>([]);
  estados: Record<number, string> = {};

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.asistencias.hoy().subscribe({
      next: (res) => {
        this.fechaServidor.set(res.data.fecha_servidor);
        this.asignacion.set(res.data.asignacion);
        this.bloqueada.set(Boolean(res.data.bloqueada));
        const list = res.data.alumnos || [];
        this.alumnos.set(list);
        this.estados = {};
        for (const al of list) {
          this.estados[al.id_inscripcion] = al.estado || 'ASISTENCIA';
        }
      },
    });
  }

  async guardar(): Promise<void> {
    const ok = await this.notify.confirm(
      'Una vez guardada, la lista de hoy quedará bloqueada y no podrá modificarse.',
      '¿Confirmar Pase de Lista?'
    );
    if (!ok) return;

    const registros = this.alumnos().map((al) => ({
      id_inscripcion: al.id_inscripcion,
      estado: this.estados[al.id_inscripcion] || 'ASISTENCIA',
    }));

    this.asistencias.guardarPaseLista({ fecha: this.fechaServidor(), registros }).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo guardar la lista.'),
    });
  }
}
