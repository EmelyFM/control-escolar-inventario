import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { Alumno, Docente, Incidencia } from '../../core/models/school.model';
import { AlumnosService } from '../../core/services/alumnos.service';
import { DocentesService } from '../../core/services/docentes.service';
import { IncidenciasService } from '../../core/services/incidencias.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-incidencias',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Incidencias Escolares (RN-10)</h4>
      <button class="btn btn-telesec" (click)="openNew()">
        <i class="bi bi-plus-lg me-1"></i>Nueva Incidencia
      </button>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white d-flex gap-2">
            <select class="form-select form-select-sm w-auto" [(ngModel)]="filtroModalidad" (ngModelChange)="load()">
              <option value="">Todas las modalidades</option>
              <option value="ALUMNO_DOCENTE">ALUMNO_DOCENTE</option>
              <option value="ALUMNO_ALUMNO">ALUMNO_ALUMNO</option>
            </select>
            <select class="form-select form-select-sm w-auto" [(ngModel)]="filtroEstado" (ngModelChange)="load()">
              <option value="">Todos los estados</option>
              <option value="ABIERTA">ABIERTA</option>
              <option value="EN_SEGUIMIENTO">EN_SEGUIMIENTO</option>
              <option value="CERRADA">CERRADA</option>
            </select>
          </div>
          <div class="list-group list-group-flush">
            @for (inc of items(); track inc.id_incidencia) {
              <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <span class="badge bg-primary me-1">{{ inc.modalidad }}</span>
                    <span class="badge"
                      [class.bg-danger]="inc.estado === 'ABIERTA'"
                      [class.bg-warning]="inc.estado === 'EN_SEGUIMIENTO'"
                      [class.bg-success]="inc.estado === 'CERRADA'">
                      {{ inc.estado }}
                    </span>
                    <small class="text-muted ms-2">{{ inc.fecha }}</small>
                  </div>
                  <div>
                    <button class="btn btn-sm btn-outline-primary me-1" (click)="edit(inc)"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" (click)="remove(inc)"><i class="bi bi-trash"></i></button>
                  </div>
                </div>
                <p class="mt-2 mb-1 small">{{ inc.descripcion }}</p>
                <div class="small text-muted">
                  <strong>Participantes:</strong>
                  @for (p of inc.participantes; track $index; let last = $last) {
                    {{ p.nombre }} ({{ p.tipo_participante }}){{ last ? '' : ', ' }}
                  }
                </div>
              </div>
            } @empty {
              <div class="p-4 text-center text-muted">Sin incidencias registradas.</div>
            }
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            {{ editingId() ? 'Editar Incidencia' : 'Registrar Incidencia' }}
          </div>
          <div class="card-body">
            <form [formGroup]="form" (ngSubmit)="save()">
              <div class="row g-2 mb-2">
                <div class="col-6">
                  <label class="form-label">Modalidad</label>
                  <select class="form-select form-select-sm" formControlName="modalidad">
                    <option value="ALUMNO_ALUMNO">ALUMNO_ALUMNO</option>
                    <option value="ALUMNO_DOCENTE">ALUMNO_DOCENTE</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label">Fecha</label>
                  <input type="date" class="form-control form-control-sm" formControlName="fecha" />
                </div>
              </div>

              <div class="mb-2">
                <label class="form-label">Alumnos Involucrados (Ctrl+clic para varios)</label>
                <select multiple class="form-select form-select-sm" size="4" [(ngModel)]="selectedAlumnos" [ngModelOptions]="{standalone: true}">
                  @for (a of alumnos(); track a.id_alumno) {
                    <option [ngValue]="a.id_alumno">{{ a.nombre_completo }}</option>
                  }
                </select>
              </div>

              @if (form.controls.modalidad.value === 'ALUMNO_DOCENTE') {
                <div class="mb-2">
                  <label class="form-label">Docentes Involucrados</label>
                  <select multiple class="form-select form-select-sm" size="3" [(ngModel)]="selectedDocentes" [ngModelOptions]="{standalone: true}">
                    @for (d of docentes(); track d.id_docente) {
                      <option [ngValue]="d.id_docente">{{ d.nombre_completo }}</option>
                    }
                  </select>
                </div>
              }

              <div class="mb-2">
                <label class="form-label">Descripción</label>
                <textarea class="form-control form-control-sm" rows="2" formControlName="descripcion"></textarea>
              </div>
              <div class="mb-2">
                <label class="form-label">Acuerdos</label>
                <textarea class="form-control form-control-sm" rows="2" formControlName="acuerdos"></textarea>
              </div>
              <div class="mb-2">
                <label class="form-label">Compromisos</label>
                <textarea class="form-control form-control-sm" rows="2" formControlName="compromisos"></textarea>
              </div>
              <div class="mb-2">
                <label class="form-label">Seguimiento</label>
                <textarea class="form-control form-control-sm" rows="2" formControlName="seguimiento"></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label">Estado</label>
                <select class="form-select form-select-sm" formControlName="estado">
                  <option value="ABIERTA">ABIERTA</option>
                  <option value="EN_SEGUIMIENTO">EN_SEGUIMIENTO</option>
                  <option value="CERRADA">CERRADA</option>
                </select>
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
export class IncidenciasComponent implements OnInit {
  private readonly incidenciasService = inject(IncidenciasService);
  private readonly alumnosService = inject(AlumnosService);
  private readonly docentesService = inject(DocentesService);
  private readonly notify = inject(NotifyService);
  private readonly fb = inject(FormBuilder);

  readonly items = signal<Incidencia[]>([]);
  readonly alumnos = signal<Alumno[]>([]);
  readonly docentes = signal<Docente[]>([]);
  readonly editingId = signal<number | null>(null);

  filtroModalidad = '';
  filtroEstado = '';
  selectedAlumnos: number[] = [];
  selectedDocentes: number[] = [];

  readonly form = this.fb.nonNullable.group({
    modalidad: ['ALUMNO_ALUMNO' as 'ALUMNO_DOCENTE' | 'ALUMNO_ALUMNO'],
    fecha: [new Date().toISOString().slice(0, 10), [Validators.required]],
    descripcion: ['', [Validators.required, Validators.minLength(5)]],
    acuerdos: ['', [Validators.required, Validators.minLength(5)]],
    compromisos: ['', [Validators.required, Validators.minLength(5)]],
    seguimiento: [''],
    estado: ['ABIERTA' as 'ABIERTA' | 'EN_SEGUIMIENTO' | 'CERRADA'],
  });

  ngOnInit(): void {
    this.alumnosService.list(true).subscribe({ next: (r) => this.alumnos.set(r.data.items) });
    this.docentesService.list(true).subscribe({ next: (r) => this.docentes.set(r.data.items) });
    this.load();
  }

  load(): void {
    this.incidenciasService
      .list({
        modalidad: this.filtroModalidad || undefined,
        estado: this.filtroEstado || undefined,
      })
      .subscribe({ next: (r) => this.items.set(r.data.items) });
  }

  openNew(): void {
    this.editingId.set(null);
    this.selectedAlumnos = [];
    this.selectedDocentes = [];
    this.form.reset({
      modalidad: 'ALUMNO_ALUMNO',
      fecha: new Date().toISOString().slice(0, 10),
      descripcion: '',
      acuerdos: '',
      compromisos: '',
      seguimiento: '',
      estado: 'ABIERTA',
    });
  }

  edit(inc: Incidencia): void {
    this.editingId.set(inc.id_incidencia);
    this.form.patchValue({
      modalidad: inc.modalidad,
      fecha: inc.fecha,
      descripcion: inc.descripcion,
      acuerdos: inc.acuerdos,
      compromisos: inc.compromisos,
      seguimiento: inc.seguimiento ?? '',
      estado: inc.estado,
    });
    this.selectedAlumnos = inc.participantes
      .filter((p) => p.tipo_participante === 'ALUMNO' && p.id_alumno)
      .map((p) => Number(p.id_alumno));
    this.selectedDocentes = inc.participantes
      .filter((p) => p.tipo_participante === 'DOCENTE' && p.id_docente)
      .map((p) => Number(p.id_docente));
  }

  save(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }
    const val = this.form.getRawValue();
    const body = {
      modalidad: val.modalidad,
      fecha: val.fecha,
      descripcion: val.descripcion.trim(),
      acuerdos: val.acuerdos.trim(),
      compromisos: val.compromisos.trim(),
      seguimiento: val.seguimiento.trim(),
      estado: val.estado,
      alumnos: this.selectedAlumnos,
      docentes: val.modalidad === 'ALUMNO_DOCENTE' ? this.selectedDocentes : [],
    };

    const req = this.editingId()
      ? this.incidenciasService.update(this.editingId()!, body)
      : this.incidenciasService.create(body);

    req.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.openNew();
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'Error al guardar incidencia.'),
    });
  }

  async remove(inc: Incidencia): Promise<void> {
    const ok = await this.notify.confirm('¿Eliminar esta incidencia escolar?');
    if (!ok) return;
    this.incidenciasService.delete(inc.id_incidencia).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo eliminar.'),
    });
  }
}
