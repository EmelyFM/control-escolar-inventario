import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { Alumno, CicloEscolar, Grupo, Inscripcion } from '../../core/models/school.model';
import { AlumnosService } from '../../core/services/alumnos.service';
import { CatalogosService } from '../../core/services/catalogos.service';
import { InscripcionesService } from '../../core/services/inscripciones.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inscripciones',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Gestión de Inscripciones (RN-04)</h4>
      <button
        type="button"
        class="btn btn-sm"
        [class.btn-telesec]="!showPromocion()"
        [class.btn-outline-secondary]="showPromocion()"
        (click)="togglePromocion()"
      >
        <i class="bi bi-arrow-up-right-circle me-1"></i>
        {{ showPromocion() ? 'Ocultar Promoción de Grupo' : 'Promover Grupo al Siguiente Grado' }}
      </button>
    </div>

    @if (showPromocion()) {
      <div class="card border-0 shadow-sm mb-4 border-start border-4 border-primary">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
          <span>Promover Grupo al Siguiente Grado (Todos o Seleccionados)</span>
          <span class="badge bg-primary-subtle text-primary-emphasis">
            {{ seleccionadosCount() }} de {{ candidatosGrupo().length }} seleccionados
          </span>
        </div>
        <div class="card-body">
          <div class="row g-3 align-items-end mb-3">
            <div class="col-md-3">
              <label class="form-label small mb-1">Ciclo Origen</label>
              <select class="form-select form-select-sm" [(ngModel)]="promo.id_ciclo_origen" (ngModelChange)="cargarCandidatos()">
                @for (c of ciclos(); track c.id_ciclo) {
                  <option [ngValue]="c.id_ciclo">{{ c.nombre }} {{ c.activo == 1 ? '(Activo)' : '' }}</option>
                }
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small mb-1">Grupo Origen *</label>
              <select class="form-select form-select-sm" [(ngModel)]="promo.id_grupo_origen" (ngModelChange)="onGrupoOrigenChange()">
                <option [ngValue]="0">Selecciona grupo...</option>
                @for (g of grupos(); track g.id_grupo) {
                  <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
                }
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small mb-1">Grupo Destino (Siguiente Grado) *</label>
              <select class="form-select form-select-sm" [(ngModel)]="promo.id_grupo_destino">
                <option [ngValue]="0">Selecciona destino...</option>
                @for (g of grupos(); track g.id_grupo) {
                  <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
                }
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small mb-1">Ciclo Destino (Actual Activo)</label>
              <select class="form-select form-select-sm" [(ngModel)]="promo.id_ciclo_destino" disabled>
                @for (c of ciclos(); track c.id_ciclo) {
                  <option [ngValue]="c.id_ciclo">{{ c.nombre }} {{ c.activo == 1 ? '(Activo)' : '' }}</option>
                }
              </select>
            </div>
          </div>

          @if (promo.id_grupo_origen > 0) {
            <div class="table-responsive border rounded mb-3">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 42px;" class="text-center">
                      <input
                        type="checkbox"
                        class="form-check-input"
                        [checked]="todosSeleccionados()"
                        (change)="toggleTodos($event)"
                        title="Seleccionar todos o ninguno"
                      />
                    </th>
                    <th>CURP</th>
                    <th>Alumno</th>
                    <th>Grupo Actual</th>
                  </tr>
                </thead>
                <tbody>
                  @for (c of candidatosGrupo(); track c.id_alumno) {
                    <tr>
                      <td class="text-center">
                        <input
                          type="checkbox"
                          class="form-check-input"
                          [checked]="isSelected(c.id_alumno)"
                          (change)="toggleAlumno(c.id_alumno, $event)"
                        />
                      </td>
                      <td class="font-monospace small">{{ c.curp }}</td>
                      <td>{{ c.alumno_nombre }}</td>
                      <td class="small">{{ c.grado_nombre }} "{{ c.grupo_nombre }}"</td>
                    </tr>
                  } @empty {
                    <tr>
                      <td colspan="4" class="text-center text-muted py-3">
                        No hay alumnos activos inscritos en el grupo y ciclo origen seleccionados.
                      </td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" (click)="seleccionarTodos(true)">
                  Seleccionar todos
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" (click)="seleccionarTodos(false)">
                  Limpiar selección
                </button>
              </div>
              <button
                type="button"
                class="btn btn-success btn-sm"
                [disabled]="seleccionadosCount() === 0 || promo.id_grupo_destino <= 0"
                (click)="promoverSeleccionados()"
              >
                <i class="bi bi-check2-circle me-1"></i>
                Promover {{ seleccionadosCount() }} alumno(s) al siguiente grado
              </button>
            </div>
          }
        </div>
      </div>
    }

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <span class="fw-semibold">Inscripciones Registradas</span>
            <div class="d-flex gap-2">
              <select class="form-select form-select-sm w-auto" [(ngModel)]="filtroCiclo" (ngModelChange)="load()">
                <option [ngValue]="0">Todos los ciclos</option>
                @for (c of ciclos(); track c.id_ciclo) {
                  <option [ngValue]="c.id_ciclo">{{ c.nombre }}</option>
                }
              </select>
              <select class="form-select form-select-sm w-auto" [(ngModel)]="filtroGrupo" (ngModelChange)="load()">
                <option [ngValue]="0">Todos los grupos</option>
                @for (g of grupos(); track g.id_grupo) {
                  <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
                }
              </select>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>CURP</th>
                  <th>Alumno</th>
                  <th>Grupo</th>
                  <th>Ciclo</th>
                  <th>Estado</th>
                  <th class="text-end">Acciones</th>
                </tr>
              </thead>
              <tbody>
                @for (item of items(); track item.id_inscripcion) {
                  <tr>
                    <td class="font-monospace small">{{ item.curp }}</td>
                    <td>{{ item.alumno_nombre }}</td>
                    <td>{{ item.grado_nombre }} "{{ item.grupo_nombre }}"</td>
                    <td>{{ item.ciclo_nombre }}</td>
                    <td>
                      <span class="badge"
                        [class.bg-success]="item.estado === 'ACTIVA'"
                        [class.bg-danger]="item.estado === 'BAJA'"
                        [class.bg-warning]="item.estado === 'TRASLADO'">
                        {{ item.estado }}
                      </span>
                    </td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-danger" (click)="remove(item)"><i class="bi bi-trash"></i></button>
                    </td>
                  </tr>
                } @empty {
                  <tr><td colspan="6" class="text-center text-muted py-4">Sin inscripciones.</td></tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Nueva Inscripción (Ciclo Activo)</div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="mb-3">
                <label class="form-label">Alumno Activo</label>
                <select class="form-select" formControlName="id_alumno">
                  <option [ngValue]="0">Selecciona alumno...</option>
                  @for (a of alumnos(); track a.id_alumno) {
                    <option [ngValue]="a.id_alumno">{{ a.curp }} — {{ a.nombre_completo }}</option>
                  }
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Grupo Destino</label>
                <select class="form-select" formControlName="id_grupo">
                  <option [ngValue]="0">Selecciona grupo...</option>
                  @for (g of grupos(); track g.id_grupo) {
                    <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
                  }
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Fecha Inscripción</label>
                <input type="date" class="form-control" formControlName="fecha_inscripcion" />
              </div>
              <div class="mb-3">
                <label class="form-label">Estado</label>
                <select class="form-select" formControlName="estado">
                  <option value="ACTIVA">ACTIVA</option>
                  <option value="BAJA">BAJA</option>
                  <option value="TRASLADO">TRASLADO</option>
                </select>
              </div>
              <button type="submit" class="btn btn-telesec w-100">Inscribir Alumno</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  `,
})
export class InscripcionesComponent implements OnInit {
  private readonly inscripcionesService = inject(InscripcionesService);
  private readonly alumnosService = inject(AlumnosService);
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<Inscripcion[]>([]);
  readonly alumnos = signal<Alumno[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  readonly ciclos = signal<CicloEscolar[]>([]);

  readonly showPromocion = signal(false);
  readonly candidatosGrupo = signal<Inscripcion[]>([]);
  readonly seleccionados = signal<number[]>([]);

  readonly seleccionadosCount = computed(() => this.seleccionados().length);
  readonly todosSeleccionados = computed(() => {
    const c = this.candidatosGrupo();
    return c.length > 0 && this.seleccionados().length === c.length;
  });

  filtroCiclo = 0;
  filtroGrupo = 0;

  promo = {
    id_ciclo_origen: 0,
    id_grupo_origen: 0,
    id_grupo_destino: 0,
    id_ciclo_destino: 0,
  };

  readonly form = this.fb.nonNullable.group({
    id_alumno: [0, [Validators.required, Validators.min(1)]],
    id_grupo: [0, [Validators.required, Validators.min(1)]],
    fecha_inscripcion: [new Date().toISOString().slice(0, 10), [Validators.required]],
    estado: ['ACTIVA' as 'ACTIVA' | 'BAJA' | 'TRASLADO'],
  });

  ngOnInit(): void {
    this.alumnosService.list(true).subscribe({ next: (res) => this.alumnos.set(res.data.items) });
    this.catalogos.getGrupos(undefined, true).subscribe({ next: (res) => this.grupos.set(res.data.items) });
    this.catalogos.getCiclos().subscribe({
      next: (res) => {
        const list = res.data.items ?? [];
        this.ciclos.set(list);
        const activo = list.find((c) => Number(c.activo) === 1) ?? list[0];
        if (activo) {
          this.promo.id_ciclo_destino = activo.id_ciclo;
          const previos = list
            .filter((c) => c.id_ciclo !== activo.id_ciclo && c.fecha_inicio < activo.fecha_inicio)
            .sort((a, b) => b.fecha_inicio.localeCompare(a.fecha_inicio));
          const previo = previos[0] ?? list.find((c) => c.id_ciclo !== activo.id_ciclo) ?? activo;
          this.promo.id_ciclo_origen = previo.id_ciclo;
        }
      },
    });
    this.load();
  }

  load(): void {
    this.inscripcionesService
      .list({
        id_ciclo: this.filtroCiclo > 0 ? this.filtroCiclo : undefined,
        id_grupo: this.filtroGrupo > 0 ? this.filtroGrupo : undefined,
      })
      .subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  togglePromocion(): void {
    this.showPromocion.set(!this.showPromocion());
  }

  onGrupoOrigenChange(): void {
    const origen = this.grupos().find((g) => Number(g.id_grupo) === Number(this.promo.id_grupo_origen));
    if (origen) {
      const nextNum = Number(origen.numero_grado) + 1;
      const mismoNombre = this.grupos().find(
        (g) => Number(g.numero_grado) === nextNum && g.nombre.toUpperCase() === origen.nombre.toUpperCase()
      );
      const cualquiera = this.grupos().find((g) => Number(g.numero_grado) === nextNum);
      this.promo.id_grupo_destino = (mismoNombre ?? cualquiera)?.id_grupo ?? 0;
    } else {
      this.promo.id_grupo_destino = 0;
    }
    this.cargarCandidatos();
  }

  cargarCandidatos(): void {
    if (this.promo.id_grupo_origen <= 0 || this.promo.id_ciclo_origen <= 0) {
      this.candidatosGrupo.set([]);
      this.seleccionados.set([]);
      return;
    }
    this.inscripcionesService
      .list({ id_ciclo: this.promo.id_ciclo_origen, id_grupo: this.promo.id_grupo_origen })
      .subscribe({
        next: (res) => {
          const activos = (res.data.items ?? []).filter((i) => i.estado === 'ACTIVA');
          this.candidatosGrupo.set(activos);
          this.seleccionados.set(activos.map((a) => Number(a.id_alumno)));
        },
      });
  }

  isSelected(idAlumno: number): boolean {
    return this.seleccionados().includes(Number(idAlumno));
  }

  toggleAlumno(idAlumno: number, event: Event): void {
    const checked = (event.target as HTMLInputElement).checked;
    const id = Number(idAlumno);
    if (checked) {
      if (!this.isSelected(id)) {
        this.seleccionados.set([...this.seleccionados(), id]);
      }
    } else {
      this.seleccionados.set(this.seleccionados().filter((x) => x !== id));
    }
  }

  toggleTodos(event: Event): void {
    const checked = (event.target as HTMLInputElement).checked;
    this.seleccionarTodos(checked);
  }

  seleccionarTodos(selectAll: boolean): void {
    this.seleccionados.set(selectAll ? this.candidatosGrupo().map((c) => Number(c.id_alumno)) : []);
  }

  async promoverSeleccionados(): Promise<void> {
    const ids = this.seleccionados();
    if (ids.length === 0 || this.promo.id_grupo_destino <= 0) {
      this.notify.warning('Selecciona al menos un alumno y el grupo destino.');
      return;
    }

    const destino = this.grupos().find((g) => Number(g.id_grupo) === Number(this.promo.id_grupo_destino));
    const desc = destino ? `${destino.grado_nombre} "${destino.nombre}"` : 'el grupo destino';
    const ok = await this.notify.confirm(
      `¿Promover a ${ids.length} alumno(s) seleccionado(s) hacia ${desc}?`,
      'Confirmar promoción de grupo',
      'Sí, promover'
    );
    if (!ok) return;

    this.inscripcionesService
      .promover({
        accion: 'PROMOVER',
        alumnos: ids,
        id_grupo_destino: Number(this.promo.id_grupo_destino),
        id_ciclo_destino: Number(this.promo.id_ciclo_destino) || undefined,
        actualizar_si_existe: true,
        fecha_inscripcion: new Date().toISOString().slice(0, 10),
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.cargarCandidatos();
          this.load();
        },
        error: (err) => this.notify.error(err?.error?.message ?? 'No se pudo completar la promoción.'),
      });
  }

  save(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    this.inscripcionesService
      .create({
        id_alumno: Number(val.id_alumno),
        id_grupo: Number(val.id_grupo),
        fecha_inscripcion: val.fecha_inscripcion,
        estado: val.estado,
      })
      .subscribe({
        next: (res) => {
          this.notify.success(res.message);
          this.form.patchValue({ id_alumno: 0 });
          this.load();
        },
        error: (err) => this.notify.error(err.error?.message || 'Error al inscribir.'),
      });
  }

  async remove(item: Inscripcion): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar la inscripción de ${item.alumno_nombre}?`, 'Confirmar eliminación');
    if (!ok) return;
    this.inscripcionesService.delete(item.id_inscripcion).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
