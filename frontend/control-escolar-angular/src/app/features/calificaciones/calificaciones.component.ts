import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { CicloEscolar, Grupo, Materia, PeriodoEvaluacion } from '../../core/models/school.model';
import { AuthService } from '../../core/services/auth.service';
import { CalificacionesService } from '../../core/services/calificaciones.service';
import { CatalogosService } from '../../core/services/catalogos.service';
import { EvaluacionesService } from '../../core/services/evaluaciones.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-calificaciones',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">
      {{ auth.isDocente() ? 'Sábana de Calificaciones' : 'Consulta de Calificaciones' }}
    </h4>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body d-flex flex-wrap gap-2 align-items-end">
        @if (auth.isAdmin()) {
          <div>
            <label class="form-label small mb-1">Ciclo</label>
            <select class="form-select form-select-sm" [(ngModel)]="idCiclo">
              <option [ngValue]="0">Selecciona...</option>
              @for (c of ciclos(); track c.id_ciclo) {
                <option [ngValue]="c.id_ciclo">{{ c.nombre }}</option>
              }
            </select>
          </div>
          <div>
            <label class="form-label small mb-1">Grupo</label>
            <select class="form-select form-select-sm" [(ngModel)]="idGrupo" (ngModelChange)="onGrupoAdminChange()">
              <option [ngValue]="0">Selecciona...</option>
              @for (g of grupos(); track g.id_grupo) {
                <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
              }
            </select>
          </div>
        }
        <div>
          <label class="form-label small mb-1">Materia</label>
          <select class="form-select form-select-sm" [(ngModel)]="idMateria">
            <option [ngValue]="0">Selecciona...</option>
            @for (m of materias(); track m.id_materia) {
              <option [ngValue]="m.id_materia">{{ m.nombre }}</option>
            }
          </select>
        </div>
        <div>
          <label class="form-label small mb-1">Período</label>
          <select class="form-select form-select-sm" [(ngModel)]="idPeriodo">
            <option [ngValue]="0">Selecciona...</option>
            @for (p of periodos(); track p.id_periodo) {
              <option [ngValue]="p.id_periodo">{{ p.nombre }}</option>
            }
          </select>
        </div>
        <button class="btn btn-telesec btn-sm" (click)="cargarSabana()">
          <i class="bi bi-table me-1"></i>Cargar Sábana
        </button>
      </div>
    </div>

    @if (sabana()) {
      @if (!editable() && motivoBloqueo()) {
        <div class="alert alert-warning py-2">
          <i class="bi bi-lock me-1"></i>{{ motivoBloqueo() }}
        </div>
      }

      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Alumno</th>
                @for (act of sabana().actividades; track act.id_actividad) {
                  <th class="text-center small">
                    <div>{{ act.titulo }}</div>
                    <span class="badge bg-secondary-subtle text-dark">{{ act.ponderacion }}%</span>
                  </th>
                }
                <th class="text-center">Promedio</th>
                <th class="text-center">Estado</th>
              </tr>
            </thead>
            <tbody>
              @for (al of sabana().alumnos; track al.id_inscripcion) {
                <tr>
                  <td>
                    <div class="fw-semibold">{{ al.alumno_nombre }}</div>
                    <small class="text-muted font-monospace">{{ al.curp }}</small>
                  </td>
                  @for (act of sabana().actividades; track act.id_actividad) {
                    <td class="text-center" style="min-width: 90px;">
                      <input
                        type="number"
                        class="form-control form-control-sm text-center"
                        min="0"
                        max="10"
                        step="0.1"
                        [(ngModel)]="notas[al.id_inscripcion + '_' + act.id_actividad]"
                        [disabled]="!editable()"
                      />
                    </td>
                  }
                  <td class="text-center fw-bold">
                    {{ sabana().promedios[al.id_inscripcion]?.promedio ?? '-' }}
                  </td>
                  <td class="text-center">
                    <span class="badge"
                      [class.bg-success]="sabana().promedios[al.id_inscripcion]?.estado === 'APROBADO'"
                      [class.bg-danger]="sabana().promedios[al.id_inscripcion]?.estado === 'REPROBADO'"
                      [class.bg-secondary]="sabana().promedios[al.id_inscripcion]?.estado === 'PENDIENTE'">
                      {{ sabana().promedios[al.id_inscripcion]?.estado ?? 'PENDIENTE' }}
                    </span>
                  </td>
                </tr>
              }
            </tbody>
          </table>
        </div>

        @if (editable() && sabana().actividades.length > 0) {
          <div class="card-footer bg-white text-end">
            <button class="btn btn-telesec" (click)="guardarSabana()">
              <i class="bi bi-save me-1"></i>Guardar Calificaciones
            </button>
          </div>
        }
      </div>
    }
  `,
})
export class CalificacionesComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly calificaciones = inject(CalificacionesService);
  private readonly catalogos = inject(CatalogosService);
  private readonly evaluaciones = inject(EvaluacionesService);
  private readonly notify = inject(NotifyService);

  readonly ciclos = signal<CicloEscolar[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  readonly materias = signal<Materia[]>([]);
  readonly periodos = signal<PeriodoEvaluacion[]>([]);
  readonly sabana = signal<any>(null);
  readonly editable = signal(false);
  readonly motivoBloqueo = signal('');

  idCiclo = 0;
  idGrupo = 0;
  idMateria = 0;
  idPeriodo = 0;
  notas: Record<string, number | null> = {};

  ngOnInit(): void {
    this.evaluaciones.listPeriodos().subscribe({ next: (r) => this.periodos.set(r.data.items) });
    if (this.auth.isDocente()) {
      const idGrado = this.auth.user()?.asignacion?.id_grado;
      this.catalogos.getMaterias(idGrado, true).subscribe({ next: (r) => this.materias.set(r.data.items) });
    } else {
      this.catalogos.getCiclos().subscribe({ next: (r) => this.ciclos.set(r.data.items) });
      this.catalogos.getGrupos().subscribe({ next: (r) => this.grupos.set(r.data.items) });
    }
  }

  onGrupoAdminChange(): void {
    const g = this.grupos().find((x) => x.id_grupo === this.idGrupo);
    this.idMateria = 0;
    if (g) {
      this.catalogos.getMaterias(g.id_grado, true).subscribe({ next: (r) => this.materias.set(r.data.items) });
    }
  }

  cargarSabana(): void {
    if (!this.idMateria || !this.idPeriodo) {
      this.notify.warning('Selecciona materia y período.');
      return;
    }
    this.calificaciones
      .getSabana({
        id_materia: this.idMateria,
        id_periodo: this.idPeriodo,
        id_grupo: this.auth.isAdmin() ? this.idGrupo : undefined,
        id_ciclo: this.auth.isAdmin() ? this.idCiclo : undefined,
      })
      .subscribe({
        next: (res) => {
          this.sabana.set(res.data.sabana);
          this.editable.set(Boolean(res.data.editable));
          this.motivoBloqueo.set(res.data.motivo_bloqueo || '');
          this.notas = { ...(res.data.sabana.calificaciones || {}) };
        },
        error: (err) => this.notify.error(err.error?.message || 'Error al cargar sábana.'),
      });
  }

  guardarSabana(): void {
    const sb = this.sabana();
    if (!sb) return;

    const payloadItems: Array<{ id_inscripcion: number; id_actividad: number; calificacion: number }> = [];
    for (const al of sb.alumnos) {
      for (const act of sb.actividades) {
        const key = `${al.id_inscripcion}_${act.id_actividad}`;
        const val = this.notas[key];
        if (val !== null && val !== undefined && val !== ('' as any)) {
          payloadItems.push({
            id_inscripcion: al.id_inscripcion,
            id_actividad: act.id_actividad,
            calificacion: Number(val),
          });
        }
      }
    }

    if (payloadItems.length === 0) {
      this.notify.warning('Captura al menos una calificación.');
      return;
    }

    this.calificaciones
      .guardarSabana({
        id_materia: this.idMateria,
        id_periodo: this.idPeriodo,
        calificaciones: payloadItems,
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.sabana.set(res.data.sabana);
          this.notas = { ...(res.data.sabana.calificaciones || {}) };
        },
        error: (err) => this.notify.error(err.error?.message || 'No se pudieron guardar las calificaciones.'),
      });
  }
}
