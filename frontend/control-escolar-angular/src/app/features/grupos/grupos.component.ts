import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Grado, Grupo } from '../../core/models/school.model';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-grupos',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Catálogo de Grupos</h4>
      <button class="btn btn-telesec" (click)="openNew()">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Grupo
      </button>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Grado</th>
                  <th>Grupo</th>
                  <th>Alumnos (Ciclo Activo)</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (item of items(); track item.id_grupo) {
                  <tr>
                    <td>{{ item.grado_nombre }}</td>
                    <td class="fw-bold">{{ item.nombre }}</td>
                    <td>{{ item.total_alumnos ?? 0 }}</td>
                    <td>
                      <span class="badge" [class.bg-success]="item.activo === 1" [class.bg-secondary]="item.activo !== 1">
                        {{ item.activo === 1 ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(item)"><i class="bi bi-pencil"></i></button>
                      <button class="btn btn-sm btn-outline-danger" (click)="remove(item)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="5" class="text-center text-muted py-4">Sin grupos registrados.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">{{ editingId() ? 'Editar Grupo' : 'Registrar Grupo' }}</div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-3">
                <label class="form-label">Grado</label>
                <select class="form-select" formControlName="id_grado">
                  <option [ngValue]="0">Selecciona...</option>
                  @for (g of grados(); track g.id_grado) {
                    <option [ngValue]="g.id_grado">{{ g.nombre }}</option>
                  }
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Letra del Grupo (ej. A, B, C)</label>
                <input type="text" class="form-control text-uppercase" formControlName="nombre" maxlength="10" />
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" formControlName="activo" id="grupoActivo" />
                <label class="form-check-label" for="grupoActivo">Activo</label>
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
export class GruposComponent implements OnInit {
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<Grupo[]>([]);
  readonly grados = signal<Grado[]>([]);
  readonly editingId = signal<number | null>(null);

  readonly form = this.fb.nonNullable.group({
    id_grado: [0, [Validators.required, Validators.min(1)]],
    nombre: ['', [Validators.required, Validators.maxLength(10)]],
    activo: [true],
  });

  ngOnInit(): void {
    this.catalogos.getGrados(true).subscribe({ next: (res) => this.grados.set(res.data.items) });
    this.load();
  }

  load(): void {
    this.catalogos.getGrupos().subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  openNew(): void {
    this.editingId.set(null);
    this.form.reset({ id_grado: 0, nombre: '', activo: true });
  }

  edit(item: Grupo): void {
    this.editingId.set(item.id_grupo);
    this.form.patchValue({
      id_grado: Number(item.id_grado),
      nombre: item.nombre,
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
      id_grado: Number(val.id_grado),
      nombre: val.nombre.trim().toUpperCase(),
      activo: val.activo ? 1 : 0,
    };
    const req = this.editingId()
      ? this.catalogos.updateGrupo(this.editingId()!, payload)
      : this.catalogos.createGrupo(payload);

    req.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.openNew();
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al guardar grupo.'),
    });
  }

  async remove(item: Grupo): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar el grupo "${item.grado_nombre} ${item.nombre}"?`);
    if (!ok) return;

    this.catalogos.deleteGrupo(item.id_grupo).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
