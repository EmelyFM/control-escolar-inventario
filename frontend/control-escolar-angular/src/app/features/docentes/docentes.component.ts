import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { AsignacionDocente, Docente, Grupo } from '../../core/models/school.model';
import { CatalogosService } from '../../core/services/catalogos.service';
import { DocentesService } from '../../core/services/docentes.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-docentes',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Docentes y Asignaciones Titulares</h4>

    <div class="row g-4 mb-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Plantilla Docente</div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nombre Completo</th>
                  <th>Usuario</th>
                  <th>Grupo Actual</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (d of docentes(); track d.id_docente) {
                  <tr>
                    <td>{{ d.nombre_completo }}</td>
                    <td>
                      @if (d.username) {
                        <span class="badge bg-light text-dark border">{{ d.username }}</span>
                      } @else {
                        <button class="btn btn-sm btn-outline-secondary" (click)="selectForAccount(d)">
                          Crear cuenta
                        </button>
                      }
                    </td>
                    <td>
                      @if (d.grado_actual) {
                        <span class="badge bg-primary-subtle text-primary-emphasis">{{ d.grado_actual }} "{{ d.grupo_actual }}"</span>
                      } @else {
                        <span class="text-muted small">Sin grupo</span>
                      }
                    </td>
                    <td>
                      <span class="badge" [class.bg-success]="d.activo === 1" [class.bg-secondary]="d.activo !== 1">
                        {{ d.activo === 1 ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(d)"><i class="bi bi-pencil"></i></button>
                      <button class="btn btn-sm btn-outline-danger" (click)="remove(d)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="5" class="text-center text-muted py-4">Sin docentes registrados.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
          <div class="card-header bg-white fw-semibold">
            {{ editingId() ? 'Editar Docente' : 'Registrar Docente (RN-02)' }}
          </div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-2">
                <label class="form-label">Nombre(s)</label>
                <input type="text" class="form-control" formControlName="nombre" />
              </div>
              <div class="mb-2">
                <label class="form-label">Apellido Paterno</label>
                <input type="text" class="form-control" formControlName="apellido_paterno" />
              </div>
              <div class="mb-3">
                <label class="form-label">Apellido Materno</label>
                <input type="text" class="form-control" formControlName="apellido_materno" />
              </div>
              @if (editingId()) {
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" formControlName="activo" id="docActivo" />
                  <label class="form-check-label" for="docActivo">Activo</label>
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

        @if (accountDocente()) {
          <div class="card border-0 shadow-sm border-start border-4 border-warning">
            <div class="card-header bg-white fw-semibold">
              Crear Cuenta: {{ accountDocente()?.nombre_completo }}
            </div>
            <div class="card-body">
              <form [formGroup]="accountForm" (ngSubmit)="saveAccount()">
                <div class="mb-2">
                  <label class="form-label">Username</label>
                  <input type="text" class="form-control" formControlName="username" placeholder="ej. docente4" />
                </div>
                <div class="mb-3">
                  <label class="form-label">Contraseña (mín. 6)</label>
                  <input type="password" class="form-control" formControlName="password" />
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-telesec-accent flex-grow-1">Crear Cuenta</button>
                  <button type="button" class="btn btn-outline-secondary" (click)="accountDocente.set(null)">Cerrar</button>
                </div>
              </form>
            </div>
          </div>
        }
      </div>
    </div>

    <!-- Asignaciones 1:1 -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Asignaciones Titulares por Ciclo (RN-03)</span>
        <form [formGroup]="asigForm" (ngSubmit)="saveAsignacion()" class="d-flex flex-wrap gap-2">
          <select class="form-select form-select-sm w-auto" formControlName="id_docente">
            <option [ngValue]="0">Docente...</option>
            @for (d of docentes(); track d.id_docente) {
              @if (d.activo === 1) {
                <option [ngValue]="d.id_docente">{{ d.nombre_completo }}</option>
              }
            }
          </select>
          <select class="form-select form-select-sm w-auto" formControlName="id_grupo">
            <option [ngValue]="0">Grupo...</option>
            @for (g of grupos(); track g.id_grupo) {
              <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
            }
          </select>
          <button type="submit" class="btn btn-telesec btn-sm">Asignar Titular</button>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Ciclo</th>
              <th>Grado y Grupo</th>
              <th>Docente Titular</th>
              <th>Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            @for (a of asignaciones(); track a.id_asignacion) {
              <tr>
                <td>{{ a.ciclo_nombre }}</td>
                <td class="fw-semibold">{{ a.grado_nombre }} "{{ a.grupo_nombre }}"</td>
                <td>{{ a.docente_nombre }}</td>
                <td>
                  <span class="badge" [class.bg-success]="a.activo === 1" [class.bg-secondary]="a.activo !== 1">
                    {{ a.activo === 1 ? 'Activa' : 'Inactiva' }}
                  </span>
                </td>
                <td class="text-end">
                  @if (a.activo === 1) {
                    <button class="btn btn-sm btn-outline-warning me-1" title="Desactivar" (click)="desactivarAsig(a)">
                      <i class="bi bi-pause-circle"></i>
                    </button>
                  }
                  <button class="btn btn-sm btn-outline-danger" (click)="deleteAsig(a)"><i class="bi bi-trash"></i></button>
                </td>
              </tr>
            } @empty {
              <tr><td colspan="5" class="text-center text-muted py-4">Sin asignaciones registradas.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class DocentesComponent implements OnInit {
  private readonly docentesService = inject(DocentesService);
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly docentes = signal<Docente[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  readonly asignaciones = signal<AsignacionDocente[]>([]);
  readonly editingId = signal<number | null>(null);
  readonly accountDocente = signal<Docente | null>(null);

  readonly form = this.fb.nonNullable.group({
    nombre: ['', [Validators.required, Validators.minLength(2)]],
    apellido_paterno: ['', [Validators.required, Validators.minLength(2)]],
    apellido_materno: ['', [Validators.required, Validators.minLength(2)]],
    activo: [true],
  });

  readonly accountForm = this.fb.nonNullable.group({
    username: ['', [Validators.required, Validators.minLength(4)]],
    password: ['', [Validators.required, Validators.minLength(6)]],
  });

  readonly asigForm = this.fb.nonNullable.group({
    id_docente: [0, [Validators.required, Validators.min(1)]],
    id_grupo: [0, [Validators.required, Validators.min(1)]],
  });

  ngOnInit(): void {
    this.catalogos.getGrupos(undefined, true).subscribe({ next: (res) => this.grupos.set(res.data.items) });
    this.loadAll();
  }

  loadAll(): void {
    this.docentesService.list().subscribe({ next: (res) => this.docentes.set(res.data.items) });
    this.docentesService.listAsignaciones().subscribe({ next: (res) => this.asignaciones.set(res.data.items) });
  }

  openNew(): void {
    this.editingId.set(null);
    this.form.reset({ nombre: '', apellido_paterno: '', apellido_materno: '', activo: true });
  }

  edit(d: Docente): void {
    this.editingId.set(d.id_docente);
    this.form.patchValue({
      nombre: d.nombre,
      apellido_paterno: d.apellido_paterno,
      apellido_materno: d.apellido_materno,
      activo: Number(d.activo) === 1,
    });
  }

  save(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    const req = this.editingId()
      ? this.docentesService.update(this.editingId()!, {
          nombre: val.nombre.trim(),
          apellido_paterno: val.apellido_paterno.trim(),
          apellido_materno: val.apellido_materno.trim(),
          activo: val.activo ? 1 : 0,
        })
      : this.docentesService.create({
          nombre: val.nombre.trim(),
          apellido_paterno: val.apellido_paterno.trim(),
          apellido_materno: val.apellido_materno.trim(),
        });

    req.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.openNew();
        this.loadAll();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al guardar docente.'),
    });
  }

  async remove(d: Docente): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar al docente "${d.nombre_completo}"?`);
    if (!ok) return;

    this.docentesService.delete(d.id_docente).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.loadAll();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }

  selectForAccount(d: Docente): void {
    this.accountDocente.set(d);
    this.accountForm.reset({ username: '', password: '' });
  }

  saveAccount(): void {
    const doc = this.accountDocente();
    if (!doc || this.accountForm.invalid) {
      this.accountForm.markAllAsTouched();
      return;
    }
    const val = this.accountForm.getRawValue();
    this.docentesService.crearCuenta(doc.id_docente, { username: val.username.trim(), password: val.password }).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.accountDocente.set(null);
        this.loadAll();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo crear la cuenta.'),
    });
  }

  saveAsignacion(): void {
    if (this.asigForm.invalid) {
      this.notify.warning('Selecciona un docente y un grupo activos.');
      return;
    }
    const val = this.asigForm.getRawValue();
    this.docentesService
      .createAsignacion({ id_docente: Number(val.id_docente), id_grupo: Number(val.id_grupo) })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.asigForm.reset({ id_docente: 0, id_grupo: 0 });
          this.loadAll();
        },
        error: (err) => this.notify.error(err.error?.message || 'Error al asignar titular.'),
      });
  }

  async desactivarAsig(a: AsignacionDocente): Promise<void> {
    const ok = await this.notify.confirm(`¿Desactivar la asignación de ${a.docente_nombre} en ${a.grado_nombre} "${a.grupo_nombre}"?`);
    if (!ok) return;
    this.docentesService.desactivarAsignacion(a.id_asignacion).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.loadAll();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al desactivar.'),
    });
  }

  async deleteAsig(a: AsignacionDocente): Promise<void> {
    const ok = await this.notify.confirm('¿Eliminar esta asignación?');
    if (!ok) return;
    this.docentesService.deleteAsignacion(a.id_asignacion).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.loadAll();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
