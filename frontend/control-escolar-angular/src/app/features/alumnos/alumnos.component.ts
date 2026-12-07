import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { Alumno, Grupo } from '../../core/models/school.model';
import { AlumnosService } from '../../core/services/alumnos.service';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-alumnos',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Gestión de Alumnos</h4>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-success btn-sm" (click)="descargarPlantilla()">
          <i class="bi bi-file-earmark-excel me-1"></i>Plantilla Excel
        </button>
        <label class="btn btn-outline-primary btn-sm mb-0">
          <i class="bi bi-upload me-1"></i>Importar Excel
          <input type="file" accept=".xlsx,.xls" hidden (change)="onFileSelected($event)" />
        </label>
        <button class="btn btn-telesec btn-sm" (click)="openNew()">
          <i class="bi bi-person-plus me-1"></i>Nuevo Alumno
        </button>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Padrón de Alumnos ({{ filtered().length }})</span>
            <input
              type="search"
              class="form-control form-control-sm w-auto"
              placeholder="Buscar CURP o nombre..."
              [(ngModel)]="searchTerm"
            />
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>CURP</th>
                  <th>Nombre Completo</th>
                  <th>Grupo Actual</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (item of filtered(); track item.id_alumno) {
                  <tr>
                    <td class="font-monospace small">{{ item.curp }}</td>
                    <td>{{ item.nombre_completo }}</td>
                    <td>
                      @if (item.grado_nombre) {
                        <span class="badge bg-info-subtle text-info-emphasis">
                          {{ item.grado_nombre }} "{{ item.grupo_nombre }}"
                        </span>
                      } @else {
                        <span class="text-muted small">Sin inscripción</span>
                      }
                    </td>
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
                  <tr><td colspan="5" class="text-center text-muted py-4">No se encontraron alumnos.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            {{ editingId() ? 'Editar Alumno' : 'Registrar Alumno (RN-01, RN-02)' }}
          </div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-3">
                <label class="form-label">CURP (18 caracteres)</label>
                <input type="text" class="form-control text-uppercase font-monospace" formControlName="curp" maxlength="18" />
              </div>
              <div class="mb-3">
                <label class="form-label">Nombre(s)</label>
                <input type="text" class="form-control" formControlName="nombre" maxlength="80" />
              </div>
              <div class="mb-3">
                <label class="form-label">Apellido Paterno</label>
                <input type="text" class="form-control" formControlName="apellido_paterno" maxlength="80" />
              </div>
              <div class="mb-3">
                <label class="form-label">Apellido Materno</label>
                <input type="text" class="form-control" formControlName="apellido_materno" maxlength="80" />
              </div>

              @if (!editingId()) {
                <div class="mb-3">
                  <label class="form-label">Inscripción directa (opcional)</label>
                  <select class="form-select" formControlName="id_grupo">
                    <option [ngValue]="0">Sin inscribir ahora</option>
                    @for (g of grupos(); track g.id_grupo) {
                      <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
                    }
                  </select>
                </div>
              } @else {
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" formControlName="activo" id="alumnoActivo" />
                  <label class="form-check-label" for="alumnoActivo">Activo</label>
                </div>
              }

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
export class AlumnosComponent implements OnInit {
  private readonly alumnosService = inject(AlumnosService);
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<Alumno[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  readonly editingId = signal<number | null>(null);
  searchTerm = '';

  readonly filtered = computed(() => {
    const q = this.searchTerm.trim().toLowerCase();
    if (!q) return this.items();
    return this.items().filter(
      (a) =>
        a.curp.toLowerCase().includes(q) ||
        (a.nombre_completo ?? '').toLowerCase().includes(q)
    );
  });

  readonly form = this.fb.nonNullable.group({
    curp: ['', [Validators.required, Validators.minLength(18), Validators.maxLength(18)]],
    nombre: ['', [Validators.required, Validators.minLength(2)]],
    apellido_paterno: ['', [Validators.required, Validators.minLength(2)]],
    apellido_materno: ['', [Validators.required, Validators.minLength(2)]],
    id_grupo: [0],
    activo: [true],
  });

  ngOnInit(): void {
    this.catalogos.getGrupos(undefined, true).subscribe({ next: (res) => this.grupos.set(res.data.items) });
    this.load();
  }

  load(): void {
    this.alumnosService.list().subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  openNew(): void {
    this.editingId.set(null);
    this.form.reset({ curp: '', nombre: '', apellido_paterno: '', apellido_materno: '', id_grupo: 0, activo: true });
  }

  edit(item: Alumno): void {
    this.editingId.set(item.id_alumno);
    this.form.patchValue({
      curp: item.curp,
      nombre: item.nombre,
      apellido_paterno: item.apellido_paterno,
      apellido_materno: item.apellido_materno,
      activo: Number(item.activo) === 1,
    });
  }

  save(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    if (this.editingId()) {
      this.alumnosService
        .update(this.editingId()!, {
          curp: val.curp.trim().toUpperCase(),
          nombre: val.nombre.trim(),
          apellido_paterno: val.apellido_paterno.trim(),
          apellido_materno: val.apellido_materno.trim(),
          activo: val.activo ? 1 : 0,
        })
        .subscribe({
          next: (res) => {
            this.notify.success(res.message);
            this.openNew();
            this.load();
          },
          error: (err) => this.notify.error(err.error?.message || 'Error al actualizar alumno.'),
        });
      return;
    }

    this.alumnosService
      .create({
        curp: val.curp.trim().toUpperCase(),
        nombre: val.nombre.trim(),
        apellido_paterno: val.apellido_paterno.trim(),
        apellido_materno: val.apellido_materno.trim(),
        id_grupo: val.id_grupo > 0 ? Number(val.id_grupo) : null,
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.openNew();
          this.load();
        },
        error: (err) => this.notify.error(err.error?.message || 'Error al registrar alumno.'),
      });
  }

  async remove(item: Alumno): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar al alumno "${item.nombre_completo}"?`);
    if (!ok) return;

    this.alumnosService.delete(item.id_alumno).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }

  descargarPlantilla(): void {
    this.alumnosService.plantillaExcel().subscribe({
      next: (blob) => triggerBlobDownload(blob, 'plantilla_alumnos_ingreso.xlsx'),
      error: () => this.notify.error('No se pudo descargar la plantilla.'),
    });
  }

  onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    this.alumnosService.importarExcel(file).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
        input.value = '';
      },
      error: (err) => {
        this.notify.error(err.error?.message || 'Error al importar Excel.');
        input.value = '';
      },
    });
  }
}
