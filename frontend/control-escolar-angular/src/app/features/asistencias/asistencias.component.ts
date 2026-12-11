import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import Swal from 'sweetalert2';
import { AsistenciaItem, CicloEscolar, Grupo } from '../../core/models/school.model';
import { AsistenciasService } from '../../core/services/asistencias.service';
import { AuthService } from '../../core/services/auth.service';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-asistencias',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Asistencias y Justificaciones</h4>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-success btn-sm" (click)="exportarExcel()">
          <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel
        </button>
        @if (auth.isAdmin()) {
          <button class="btn btn-outline-secondary btn-sm" (click)="descargarPlantilla()">
            <i class="bi bi-download me-1"></i>Plantilla
          </button>
          <label class="btn btn-telesec btn-sm mb-0">
            <i class="bi bi-upload me-1"></i>Importar Excel
            <input type="file" accept=".xlsx,.xls" hidden (change)="onImport($event)" />
          </label>
        }
      </div>
    </div>

    <!-- Filtros -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body d-flex flex-wrap gap-2 align-items-end">
        @if (auth.isAdmin()) {
          <div>
            <label class="form-label small mb-1">Ciclo</label>
            <select class="form-select form-select-sm" [(ngModel)]="filtros.id_ciclo" (ngModelChange)="load()">
              <option [ngValue]="0">Todos</option>
              @for (c of ciclos(); track c.id_ciclo) {
                <option [ngValue]="c.id_ciclo">{{ c.nombre }}</option>
              }
            </select>
          </div>
          <div>
            <label class="form-label small mb-1">Grupo</label>
            <select class="form-select form-select-sm" [(ngModel)]="filtros.id_grupo" (ngModelChange)="load()">
              <option [ngValue]="0">Todos</option>
              @for (g of grupos(); track g.id_grupo) {
                <option [ngValue]="g.id_grupo">{{ g.grado_nombre }} "{{ g.nombre }}"</option>
              }
            </select>
          </div>
        }
        <div>
          <label class="form-label small mb-1">Fecha</label>
          <input type="date" class="form-control form-control-sm" [(ngModel)]="filtros.fecha" (ngModelChange)="load()" />
        </div>
        <div>
          <label class="form-label small mb-1">Estado</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.estado" (ngModelChange)="load()">
            <option value="">Todos</option>
            <option value="ASISTENCIA">ASISTENCIA</option>
            <option value="FALTA">FALTA</option>
            <option value="RETARDO">RETARDO</option>
            <option value="JUSTIFICADA">JUSTIFICADA</option>
          </select>
        </div>
        <button class="btn btn-sm btn-outline-secondary" (click)="limpiar()">Limpiar</button>
      </div>
    </div>

    <!-- Resumen -->
    <div class="row g-2 mb-3">
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-2 text-center">
          <small class="text-muted">Asistencias</small>
          <div class="fw-bold fs-5 text-success">{{ resumen().asistencias }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-2 text-center">
          <small class="text-muted">Faltas</small>
          <div class="fw-bold fs-5 text-danger">{{ resumen().faltas }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-2 text-center">
          <small class="text-muted">Retardos</small>
          <div class="fw-bold fs-5 text-warning">{{ resumen().retardos }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-2 text-center">
          <small class="text-muted">Justificadas</small>
          <div class="fw-bold fs-5 text-info">{{ resumen().justificadas }}</div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Fecha</th>
              <th>Alumno</th>
              <th>Grupo</th>
              <th>Estado</th>
              <th>Motivo Justificación</th>
              @if (auth.isAdmin()) {
                <th class="text-end">Acción</th>
              }
            </tr>
          </thead>
          <tbody>
            @for (item of items(); track item.id_asistencia) {
              <tr>
                <td>{{ item.fecha }}</td>
                <td>
                  <div>{{ item.alumno_nombre }}</div>
                  <small class="text-muted font-monospace">{{ item.curp }}</small>
                </td>
                <td>{{ item.grado_nombre }} "{{ item.grupo_nombre }}"</td>
                <td>
                  <span class="badge"
                    [class.bg-success]="item.estado === 'ASISTENCIA'"
                    [class.bg-danger]="item.estado === 'FALTA'"
                    [class.bg-warning]="item.estado === 'RETARDO'"
                    [class.bg-info]="item.estado === 'JUSTIFICADA'">
                    {{ item.estado }}
                  </span>
                </td>
                <td class="small">{{ item.motivo_justificacion || '-' }}</td>
                @if (auth.isAdmin()) {
                  <td class="text-end">
                    @if (item.estado === 'FALTA' || item.estado === 'RETARDO') {
                      <button class="btn btn-sm btn-outline-info" (click)="justificar(item)">Justificar</button>
                    }
                  </td>
                }
              </tr>
            } @empty {
              <tr><td [attr.colspan]="auth.isAdmin() ? 6 : 5" class="text-center text-muted py-4">Sin registros.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class AsistenciasComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly asistenciasService = inject(AsistenciasService);
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<AsistenciaItem[]>([]);
  readonly resumen = signal({ asistencias: 0, faltas: 0, retardos: 0, justificadas: 0 });
  readonly ciclos = signal<CicloEscolar[]>([]);
  readonly grupos = signal<Grupo[]>([]);

  filtros = { id_ciclo: 0, id_grupo: 0, fecha: '', estado: '' };

  ngOnInit(): void {
    if (this.auth.isAdmin()) {
      this.catalogos.getCiclos().subscribe({ next: (r) => this.ciclos.set(r.data.items) });
      this.catalogos.getGrupos().subscribe({ next: (r) => this.grupos.set(r.data.items) });
    }
    this.load();
  }

  load(): void {
    this.asistenciasService
      .list({
        id_ciclo: this.filtros.id_ciclo > 0 ? this.filtros.id_ciclo : undefined,
        id_grupo: this.filtros.id_grupo > 0 ? this.filtros.id_grupo : undefined,
        fecha: this.filtros.fecha || undefined,
        estado: this.filtros.estado || undefined,
      })
      .subscribe({
        next: (res) => {
          this.items.set(res.data.items);
          this.resumen.set(res.data.resumen);
        },
      });
  }

  limpiar(): void {
    this.filtros = { id_ciclo: 0, id_grupo: 0, fecha: '', estado: '' };
    this.load();
  }

  async justificar(item: AsistenciaItem): Promise<void> {
    const result = await Swal.fire({
      title: 'Justificar Falta (RN-08)',
      text: `Alumno: ${item.alumno_nombre} (${item.fecha})`,
      input: 'textarea',
      inputPlaceholder: 'Escribe el motivo de justificación...',
      showCancelButton: true,
      confirmButtonText: 'Justificar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#1B396A',
    });

    if (!result.isConfirmed || !result.value?.trim()) return;

    this.asistenciasService.justificar(item.id_asistencia, result.value.trim()).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err.error?.message || 'No se pudo justificar.'),
    });
  }

  exportarExcel(): void {
    this.asistenciasService.exportarExcel(this.filtros).subscribe({
      next: (blob) => triggerBlobDownload(blob, 'asistencias.xlsx'),
      error: () => this.notify.error('Error al exportar Excel.'),
    });
  }

  descargarPlantilla(): void {
    this.asistenciasService.plantillaExcel().subscribe({
      next: (blob) => triggerBlobDownload(blob, 'plantilla_asistencias.xlsx'),
      error: () => this.notify.error('Error al descargar plantilla.'),
    });
  }

  onImport(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    this.asistenciasService.importarExcel(file).subscribe({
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
