import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { CicloEscolar, Grupo } from '../../core/models/school.model';
import { AuthService } from '../../core/services/auth.service';
import { CatalogosService } from '../../core/services/catalogos.service';
import { NotifyService } from '../../core/services/notify.service';
import { ReportesService } from '../../core/services/reportes.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-boletas',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Boletas de Calificaciones PDF</h4>
      @if (auth.isAdmin()) {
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
      }
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>CURP</th>
              <th>Alumno</th>
              <th>Grupo</th>
              <th>Ciclo</th>
              <th class="text-center">Promedio</th>
              <th class="text-center">Resultado</th>
              <th class="text-end">Boleta</th>
            </tr>
          </thead>
          <tbody>
            @for (item of items(); track item.id_inscripcion) {
              <tr>
                <td class="font-monospace small">{{ item.curp }}</td>
                <td>{{ item.alumno_nombre }}</td>
                <td>{{ item.grado_nombre }} "{{ item.grupo_nombre }}"</td>
                <td>{{ item.ciclo_nombre }}</td>
                <td class="text-center fw-bold">{{ item.promedio_general ?? '-' }}</td>
                <td class="text-center">
                  <span class="badge"
                    [class.bg-success]="item.resultado_final === 'APROBADO'"
                    [class.bg-danger]="item.resultado_final === 'REPROBADO'"
                    [class.bg-secondary]="item.resultado_final === 'SIN CALIFICACIONES'">
                    {{ item.resultado_final }}
                  </span>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-danger" (click)="verBoleta(item)">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Ver PDF
                  </button>
                </td>
              </tr>
            } @empty {
              <tr><td colspan="7" class="text-center text-muted py-4">Sin alumnos disponibles.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class BoletasComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly reportes = inject(ReportesService);
  private readonly catalogos = inject(CatalogosService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<any[]>([]);
  readonly ciclos = signal<CicloEscolar[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  filtroCiclo = 0;
  filtroGrupo = 0;

  ngOnInit(): void {
    if (this.auth.isAdmin()) {
      this.catalogos.getCiclos().subscribe({ next: (r) => this.ciclos.set(r.data.items) });
      this.catalogos.getGrupos().subscribe({ next: (r) => this.grupos.set(r.data.items) });
    }
    this.load();
  }

  load(): void {
    this.reportes
      .listBoletas({
        id_ciclo: this.filtroCiclo > 0 ? this.filtroCiclo : undefined,
        id_grupo: this.filtroGrupo > 0 ? this.filtroGrupo : undefined,
      })
      .subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  verBoleta(item: any): void {
    this.reportes.descargarBoletaPdf(item.id_inscripcion).subscribe({
      next: (blob) => triggerBlobDownload(blob, `boleta_${item.curp}.pdf`, true),
      error: (err) => this.notify.error(err.error?.message || 'No se pudo generar la boleta PDF.'),
    });
  }
}
