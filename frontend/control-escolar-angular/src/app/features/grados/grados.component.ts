import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Grado } from '../../core/models/school.model';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-grados',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Catálogo de Grados</h4>
      <button class="btn btn-telesec" (click)="openNew()">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Grado
      </button>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>N°</th>
                  <th>Nombre</th>
                  <th>Grupos</th>
                  <th>Materias</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (item of items(); track item.id_grado) {
                  <tr>
                    <td class="fw-bold">{{ item.numero_grado }}°</td>
                    <td>{{ item.nombre }}</td>
                    <td>{{ item.total_grupos ?? 0 }}</td>
                    <td>{{ item.total_materias ?? 0 }}</td>
                    <td>
                      <span class="badge" [class.bg-success]="item.activo === 1" [class.bg-secondary]="item.activo !== 1">
                        {{ item.activo === 1 ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(item)">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button class="btn btn-sm btn-outline-danger" (click)="remove(item)">
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="6" class="text-center text-muted py-4">Sin grados registrados.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            {{ editingId() ? 'Editar Grado' : 'Registrar Grado' }}
          </div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-3">
                <label class="form-label">Número de Grado (1-12)</label>
                <input type="number" class="form-control" formControlName="numero_grado" min="1" max="12" />
              </div>
              <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" class="form-control" formControlName="nombre" placeholder="Ej. 1° Grado" />
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" formControlName="activo" id="gradoActivo" />
                <label class="form-check-label" for="gradoActivo">Activo</label>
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
export class GradosComponent implements OnInit {
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<Grado[]>([]);
  readonly editingId = signal<number | null>(null);

  readonly form = this.fb.nonNullable.group({
    numero_grado: [1, [Validators.required, Validators.min(1), Validators.max(12)]],
    nombre: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(50)]],
    activo: [true],
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.catalogos.getGrados().subscribe({
      next: (res) => this.items.set(res.data.items),
    });
  }

  openNew(): void {
    this.editingId.set(null);
    this.form.reset({ numero_grado: 1, nombre: '', activo: true });
  }

  edit(item: Grado): void {
    this.editingId.set(item.id_grado);
    this.form.patchValue({
      numero_grado: Number(item.numero_grado),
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
      numero_grado: Number(val.numero_grado),
      nombre: val.nombre.trim(),
      activo: val.activo ? 1 : 0,
    };

    const req = this.editingId()
      ? this.catalogos.updateGrado(this.editingId()!, payload)
      : this.catalogos.createGrado(payload);

    req.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.openNew();
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al guardar grado.'),
    });
  }

  async remove(item: Grado): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar el grado "${item.nombre}"?`);
    if (!ok) return;

    this.catalogos.deleteGrado(item.id_grado).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
