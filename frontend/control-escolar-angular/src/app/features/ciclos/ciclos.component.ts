import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { CicloEscolar } from '../../core/models/school.model';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-ciclos',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Ciclos Escolares</h4>
      <button class="btn btn-telesec" (click)="openNew()">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Ciclo
      </button>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nombre</th>
                  <th>Inicio</th>
                  <th>Fin</th>
                  <th>Inscripciones</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (item of items(); track item.id_ciclo) {
                  <tr>
                    <td class="fw-bold">{{ item.nombre }}</td>
                    <td>{{ item.fecha_inicio }}</td>
                    <td>{{ item.fecha_fin }}</td>
                    <td>{{ item.total_inscripciones ?? 0 }}</td>
                    <td>
                      <span class="badge" [class.bg-success]="item.activo === 1" [class.bg-secondary]="item.activo !== 1">
                        {{ item.activo === 1 ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="text-end">
                      @if (item.activo !== 1) {
                        <button class="btn btn-sm btn-outline-success me-1" title="Activar ciclo" (click)="activar(item)">
                          <i class="bi bi-check-circle"></i>
                        </button>
                      }
                      <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(item)"><i class="bi bi-pencil"></i></button>
                      <button class="btn btn-sm btn-outline-danger" (click)="remove(item)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="6" class="text-center text-muted py-4">Sin ciclos escolares registrados.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">{{ editingId() ? 'Editar Ciclo' : 'Registrar Ciclo' }}</div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-3">
                <label class="form-label">Nombre (YYYY-YYYY)</label>
                <input type="text" class="form-control" formControlName="nombre" placeholder="2026-2027" />
              </div>
              <div class="mb-3">
                <label class="form-label">Fecha de Inicio</label>
                <input type="date" class="form-control" formControlName="fecha_inicio" />
              </div>
              <div class="mb-3">
                <label class="form-label">Fecha de Fin</label>
                <input type="date" class="form-control" formControlName="fecha_fin" />
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" formControlName="activo" id="cicloActivo" />
                <label class="form-check-label" for="cicloActivo">Marcar como ciclo activo</label>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-telesec flex-grow-1">Guardar</button>
                @if (editingId()) {
                  <button type="button" class="btn btn-outline-secondary" (click)="openNew()">Cancelar</button>
                }
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  `,
})
export class CiclosComponent implements OnInit {
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<CicloEscolar[]>([]);
  readonly editingId = signal<number | null>(null);

  readonly form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required]],
    fecha_inicio: ['', [Validators.required]],
    fecha_fin: ['', [Validators.required]],
    activo: [false],
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.catalogos.getCiclos().subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  openNew(): void {
    this.editingId.set(null);
    this.form.reset({ nombre: '', fecha_inicio: '', fecha_fin: '', activo: false });
  }

  edit(item: CicloEscolar): void {
    this.editingId.set(item.id_ciclo);
    this.form.patchValue({
      nombre: item.nombre,
      fecha_inicio: item.fecha_inicio,
      fecha_fin: item.fecha_fin,
      activo: Number(item.activo) === 1,
    });
  }

  save(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    const payload = {
      nombre: val.nombre.trim(),
      fecha_inicio: val.fecha_inicio,
      fecha_fin: val.fecha_fin,
      activo: val.activo ? 1 : 0,
    };
    const req = this.editingId()
      ? this.catalogos.updateCiclo(this.editingId()!, payload)
      : this.catalogos.createCiclo(payload);

    req.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.openNew();
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al guardar ciclo.'),
    });
  }

  async activar(item: CicloEscolar): Promise<void> {
    const ok = await this.notify.confirm(`¿Activar el ciclo escolar "${item.nombre}"?`);
    if (!ok) return;

    this.catalogos.activarCiclo(item.id_ciclo).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo activar.'),
    });
  }

  async remove(item: CicloEscolar): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar el ciclo "${item.nombre}"?`);
    if (!ok) return;

    this.catalogos.deleteCiclo(item.id_ciclo).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
