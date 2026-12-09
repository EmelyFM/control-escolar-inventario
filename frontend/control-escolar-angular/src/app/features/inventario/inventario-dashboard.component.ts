import { CommonModule } from '@angular/common';
import { Component, ElementRef, OnDestroy, OnInit, ViewChild, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import Chart from 'chart.js/auto';
import { InventarioDashboardResumen } from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';

@Component({
  selector: 'app-inventario-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h4 class="fw-bold mb-0" style="color: #1B396A;">Dashboard de Inventario Escolar</h4>
        <small class="text-muted">Control institucional de bienes, mobiliario y equipo (Exclusivo Director)</small>
      </div>
      <div class="d-flex gap-2">
        <a routerLink="/inventario/productos/nuevo" class="btn btn-primary btn-sm">
          <i class="bi bi-plus-circle me-1"></i>Nuevo Artículo
        </a>
        <a routerLink="/inventario/reportes" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-file-earmark-pdf me-1"></i>Reportes
        </a>
      </div>
    </div>

    @if (resumen(); as r) {
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">Total Artículos</small>
            <div class="fs-3 fw-bold text-primary">{{ r.totales.total }}</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">Activos</small>
            <div class="fs-3 fw-bold text-success">{{ r.totales.activos }}</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">Inactivos</small>
            <div class="fs-3 fw-bold text-secondary">{{ r.totales.inactivos }}</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">En Reparación</small>
            <div class="fs-3 fw-bold text-warning">{{ r.totales.en_reparacion }}</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">Dados de Baja</small>
            <div class="fs-3 fw-bold text-danger">{{ r.totales.dados_de_baja }}</div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card border-0 shadow-sm p-3 text-center h-100">
            <small class="text-muted">Extraviados</small>
            <div class="fs-3 fw-bold text-dark">{{ r.totales.extraviados }}</div>
          </div>
        </div>
      </div>

      <div class="row g-4 mb-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Artículos por Categoría</div>
            <div class="card-body">
              <canvas #catChart style="max-height: 290px;"></canvas>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Artículos por Edificio / Ubicación</div>
            <div class="card-body">
              <canvas #ubicChart style="max-height: 290px;"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Últimos Movimientos Realizados</span>
          <a routerLink="/inventario/movimientos" class="btn btn-sm btn-outline-primary">Ver todos</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Código</th>
                <th>Artículo</th>
                <th>Tipo</th>
                <th>Ubicación Nueva</th>
                <th>Responsable Nuevo</th>
                <th>Fecha</th>
                <th>Motivo</th>
              </tr>
            </thead>
            <tbody>
              @for (m of r.ultimos_movimientos; track m.id_movimiento) {
                <tr>
                  <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ m.codigo_producto }}</span></td>
                  <td>{{ m.producto_nombre }}</td>
                  <td><span class="badge bg-secondary">{{ m.tipo_movimiento }}</span></td>
                  <td>{{ m.ubicacion_nueva_texto || '-' }}</td>
                  <td>{{ m.responsable_nuevo_texto || 'Sin asignar' }}</td>
                  <td>{{ m.fecha_movimiento }}</td>
                  <td>{{ m.motivo }}</td>
                </tr>
              } @empty {
                <tr><td colspan="7" class="text-center text-muted py-3">Sin movimientos registrados aún.</td></tr>
              }
            </tbody>
          </table>
        </div>
      </div>
    }
  `,
})
export class InventarioDashboardComponent implements OnInit, OnDestroy {
  private readonly inv = inject(InventarioService);
  readonly resumen = signal<InventarioDashboardResumen | null>(null);

  @ViewChild('catChart') catCanvas?: ElementRef<HTMLCanvasElement>;
  @ViewChild('ubicChart') ubicCanvas?: ElementRef<HTMLCanvasElement>;

  private catChartInstance?: Chart<any>;
  private ubicChartInstance?: Chart<any>;

  ngOnInit(): void {
    this.inv.getDashboard().subscribe({
      next: (res) => {
        this.resumen.set(res.data);
        setTimeout(() => this.renderCharts(), 60);
      },
    });
  }

  ngOnDestroy(): void {
    this.catChartInstance?.destroy();
    this.ubicChartInstance?.destroy();
  }

  private renderCharts(): void {
    const data = this.resumen();
    if (!data) return;

    this.catChartInstance?.destroy();
    this.ubicChartInstance?.destroy();

    if (this.catCanvas) {
      this.catChartInstance = new Chart(this.catCanvas.nativeElement, {
        type: 'bar',
        data: {
          labels: data.por_categoria.map((c) => c.categoria),
          datasets: [
            {
              label: 'Artículos',
              data: data.por_categoria.map((c) => Number(c.total)),
              backgroundColor: '#1B396A',
            },
          ],
        },
        options: { responsive: true, plugins: { legend: { display: false } } },
      });
    }

    if (this.ubicCanvas) {
      this.ubicChartInstance = new Chart(this.ubicCanvas.nativeElement, {
        type: 'doughnut',
        data: {
          labels: data.por_ubicacion.map((u) => u.edificio),
          datasets: [
            {
              data: data.por_ubicacion.map((u) => Number(u.total)),
              backgroundColor: ['#1B396A', '#7A1C33', '#2E7D32', '#ED6C02', '#0288D1', '#6A1B9A'],
            },
          ],
        },
        options: { responsive: true },
      });
    }
  }
}
