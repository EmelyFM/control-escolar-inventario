import { CommonModule } from '@angular/common';
import { Component, ElementRef, OnDestroy, OnInit, ViewChild, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import Chart from 'chart.js/auto';
import { CicloEscolar, Grado, Grupo, PeriodoEvaluacion } from '../../core/models/school.model';
import { CatalogosService } from '../../core/services/catalogos.service';
import { EvaluacionesService } from '../../core/services/evaluaciones.service';
import { ReportesService } from '../../core/services/reportes.service';

@Component({
  selector: 'app-estadisticas',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Estadísticas Escolares</h4>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body d-flex flex-wrap gap-2 align-items-end">
        <div>
          <label class="form-label small mb-1">Ciclo</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_ciclo" (ngModelChange)="load()">
            <option [ngValue]="0">Ciclo Activo</option>
            @for (c of ciclos(); track c.id_ciclo) {
              <option [ngValue]="c.id_ciclo">{{ c.nombre }}</option>
            }
          </select>
        </div>
        <div>
          <label class="form-label small mb-1">Grado</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_grado" (ngModelChange)="load()">
            <option [ngValue]="0">Todos</option>
            @for (g of grados(); track g.id_grado) {
              <option [ngValue]="g.id_grado">{{ g.nombre }}</option>
            }
          </select>
        </div>
        <div>
          <label class="form-label small mb-1">Grupo</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_grupo" (ngModelChange)="load()">
            <option [ngValue]="0">Todos</option>
            @for (gr of grupos(); track gr.id_grupo) {
              <option [ngValue]="gr.id_grupo">{{ gr.grado_nombre }} "{{ gr.nombre }}"</option>
            }
          </select>
        </div>
        <div>
          <label class="form-label small mb-1">Período</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_periodo" (ngModelChange)="load()">
            <option [ngValue]="0">Todos</option>
            @for (p of periodos(); track p.id_periodo) {
              <option [ngValue]="p.id_periodo">{{ p.nombre }}</option>
            }
          </select>
        </div>
      </div>
    </div>

    @if (stats()) {
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="card border-0 shadow-sm p-3 text-center">
            <small class="text-muted">Evaluados</small>
            <div class="fs-3 fw-bold">{{ stats().resumen.total_evaluados }}</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm p-3 text-center">
            <small class="text-muted">% Aprobación</small>
            <div class="fs-3 fw-bold text-success">{{ stats().resumen.porcentaje_aprobacion }}%</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm p-3 text-center">
            <small class="text-muted">% Reprobación</small>
            <div class="fs-3 fw-bold text-danger">{{ stats().resumen.porcentaje_reprobacion }}%</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm p-3 text-center">
            <small class="text-muted">Promedio General</small>
            <div class="fs-3 fw-bold text-primary">{{ stats().resumen.promedio_general ?? '-' }}</div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Aprobación por Grupo</div>
            <div class="card-body"><canvas #grupoChart style="max-height: 300px;"></canvas></div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Promedio por Materia</div>
            <div class="card-body"><canvas #materiaChart style="max-height: 300px;"></canvas></div>
          </div>
        </div>
      </div>
    }
  `,
})
export class EstadisticasComponent implements OnInit, OnDestroy {
  private readonly reportes = inject(ReportesService);
  private readonly catalogos = inject(CatalogosService);
  private readonly evaluaciones = inject(EvaluacionesService);

  @ViewChild('grupoChart') grupoCanvas?: ElementRef<HTMLCanvasElement>;
  @ViewChild('materiaChart') materiaCanvas?: ElementRef<HTMLCanvasElement>;

  readonly ciclos = signal<CicloEscolar[]>([]);
  readonly grados = signal<Grado[]>([]);
  readonly grupos = signal<Grupo[]>([]);
  readonly periodos = signal<PeriodoEvaluacion[]>([]);
  readonly stats = signal<any>(null);

  filtros = { id_ciclo: 0, id_grado: 0, id_grupo: 0, id_periodo: 0 };
  private chartGrupo?: Chart<any, any, any>;
  private chartMateria?: Chart<any, any, any>;

  ngOnInit(): void {
    this.catalogos.getCiclos().subscribe({ next: (r) => this.ciclos.set(r.data.items) });
    this.catalogos.getGrados().subscribe({ next: (r) => this.grados.set(r.data.items) });
    this.catalogos.getGrupos().subscribe({ next: (r) => this.grupos.set(r.data.items) });
    this.evaluaciones.listPeriodos().subscribe({ next: (r) => this.periodos.set(r.data.items) });
    this.load();
  }

  ngOnDestroy(): void {
    this.chartGrupo?.destroy();
    this.chartMateria?.destroy();
  }

  load(): void {
    this.reportes
      .getEstadisticas({
        id_ciclo: this.filtros.id_ciclo > 0 ? this.filtros.id_ciclo : undefined,
        id_grado: this.filtros.id_grado > 0 ? this.filtros.id_grado : undefined,
        id_grupo: this.filtros.id_grupo > 0 ? this.filtros.id_grupo : undefined,
        id_periodo: this.filtros.id_periodo > 0 ? this.filtros.id_periodo : undefined,
      })
      .subscribe({
        next: (res) => {
          this.stats.set(res.data);
          setTimeout(() => this.renderCharts(), 50);
        },
      });
  }

  private renderCharts(): void {
    const st = this.stats();
    if (!st) return;

    if (this.grupoCanvas) {
      this.chartGrupo?.destroy();
      const porGrupo = st.por_grupo || [];
      this.chartGrupo = new Chart(this.grupoCanvas.nativeElement, {
        type: 'bar',
        data: {
          labels: porGrupo.map((g: any) => g.etiqueta),
          datasets: [
            { label: 'Aprobados', data: porGrupo.map((g: any) => g.aprobados), backgroundColor: '#1B396A' },
            { label: 'Reprobados', data: porGrupo.map((g: any) => g.reprobados), backgroundColor: '#7A1C33' },
          ],
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
      });
    }

    if (this.materiaCanvas) {
      this.chartMateria?.destroy();
      const porMat = st.por_materia || [];
      this.chartMateria = new Chart(this.materiaCanvas.nativeElement, {
        type: 'bar',
        data: {
          labels: porMat.map((m: any) => m.nombre),
          datasets: [
            { label: 'Promedio', data: porMat.map((m: any) => m.promedio), backgroundColor: '#0d9488' },
          ],
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, max: 10 } } },
      });
    }
  }
}
