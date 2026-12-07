import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { PeriodoEvaluacion } from '../../core/models/school.model';
import { EvaluacionesService } from '../../core/services/evaluaciones.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-periodos',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Períodos de Evaluación (RN-09)</h4>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Ciclo</th>
                  <th>N°</th>
                  <th>Nombre</th>
                  <th>Vigencia</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (p of items(); track p.id_periodo) {
                  <tr>
                    <td>{{ p.ciclo_nombre }}</td>
                    <td>{{ p.numero_periodo }}</td>
                    <td class="fw-semibold">{{ p.nombre }}</td>
                    <td class="small">
                      @if (p.fechas_pendientes) {
                        <span class="text-warning fw-semibold">Fechas pendientes</span>
                      } @else {
                        {{ p.fecha_inicio }} al {{ p.fecha_fin }}
                      }
                    </td>
                    <td>
                      @if (p.vigente_hoy) {
                        <span class="badge bg-success">Vigente Hoy</span>
                      } @else if (p.activo === 1) {
                        <span class="badge bg-info text-dark">Abierto</span>
                      } @else {
                        <span class="badge bg-secondary">Cerrado</span>
                      }
                    </td>
                    <td class="text-end">
                      @if (p.ciclo_activo === 1) {
                        <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(p)">
                          <i class="bi bi-pencil"></i>
                        </button>
                      }
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="6" class="text-center text-muted py-4">Sin períodos.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        @if (editing()) {
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Configurar Fechas: {{ editing()?.nombre }}</div>
            <div class="card-body">
              <form [formGroup]="form" (ngSubmit)="save()">
                <div class="mb-3">
                  <label class="form-label">Fecha Inicio</label>
                  <input type="date" class="form-control" formControlName="fecha_inicio" />
                </div>
                <div class="mb-3">
                  <label class="form-label">Fecha Fin</label>
                  <input type="date" class="form-control" formControlName="fecha_fin" />
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" formControlName="activo" id="perActivo" />
                  <label class="form-check-label" for="perActivo">Período abierto</label>
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-telesec flex-grow-1">Guardar Cambios</button>
                  <button type="button" class="btn btn-outline-secondary" (click)="editing.set(null)">Cancelar</button>
                </div>
              </form>
            </div>
          </div>
        } @else {
          <div class="alert alert-info">
            Selecciona un período del ciclo escolar activo para configurar sus fechas de apertura y cierre.
          </div>
        }
      </div>
    </div>
  `,
})
export class PeriodosComponent implements OnInit {
  private readonly evaluaciones = inject(EvaluacionesService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<PeriodoEvaluacion[]>([]);
  readonly editing = signal<PeriodoEvaluacion | null>(null);

  readonly form = this.fb.nonNullable.group({
    fecha_inicio: ['', [Validators.required]],
    fecha_fin: ['', [Validators.required]],
    activo: [true],
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.evaluaciones.listPeriodos().subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  edit(p: PeriodoEvaluacion): void {
    this.editing.set(p);
    this.form.patchValue({
      fecha_inicio: p.fecha_inicio === '1970-01-01' ? '' : p.fecha_inicio,
      fecha_fin: p.fecha_fin === '1970-01-01' ? '' : p.fecha_fin,
      activo: Number(p.activo) === 1,
    });
  }

  save(): void {
    const p = this.editing();
    if (!p || this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    this.evaluaciones
      .updatePeriodo(p.id_periodo, {
        fecha_inicio: val.fecha_inicio,
        fecha_fin: val.fecha_fin,
        activo: val.activo ? 1 : 0,
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.editing.set(null);
          this.load();
        },
        error: (err) => this.notify.error(err.error?.message || 'Error al actualizar período.'),
      });
  }
}
