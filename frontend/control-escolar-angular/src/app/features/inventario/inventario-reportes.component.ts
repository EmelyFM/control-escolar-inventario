import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  InventarioCategoria,
  InventarioResponsable,
  InventarioUbicacion,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-inventario-reportes',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Reportes de Inventario (PDF y Excel)</h4>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small">Tipo de Reporte</label>
          <select class="form-select form-select-sm" [(ngModel)]="tipo" (ngModelChange)="consultar()">
            <option value="GENERAL">1. Inventario General</option>
            <option value="CATEGORIA">2. Inventario por Categoría</option>
            <option value="UBICACION">3. Inventario por Ubicación</option>
            <option value="RESPONSABLE">4. Inventario por Responsable</option>
            <option value="ACTIVOS">5. Artículos Activos</option>
            <option value="INACTIVOS">6. Artículos Inactivos</option>
            <option value="EN_REPARACION">7. Artículos en Reparación</option>
            <option value="DADOS_DE_BAJA">8. Artículos Dados de Baja</option>
            <option value="MOVIMIENTOS">9. Historial de Movimientos</option>
            <option value="MANTENIMIENTOS">10. Historial de Mantenimientos</option>
          </select>
        </div>

        <div class="col-md-2">
          <label class="form-label small">Categoría</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_categoria" (ngModelChange)="consultar()">
            <option value="">Todas</option>
            @for (c of categorias(); track c.id_categoria) {
              <option [value]="c.id_categoria">{{ c.nombre }}</option>
            }
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small">Ubicación</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_ubicacion" (ngModelChange)="consultar()">
            <option value="">Todas</option>
            @for (u of ubicaciones(); track u.id_ubicacion) {
              <option [value]="u.id_ubicacion">{{ u.edificio }} - {{ u.area }}</option>
            }
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small">Responsable</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_responsable" (ngModelChange)="consultar()">
            <option value="">Todos</option>
            @for (r of responsables(); track r.id_responsable) {
              <option [value]="r.id_responsable">{{ r.nombre_completo }}</option>
            }
          </select>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
          <button class="btn btn-danger btn-sm" (click)="descargarPdf()">
            <i class="bi bi-file-earmark-pdf me-1"></i>Generar PDF
          </button>
          <button class="btn btn-success btn-sm" (click)="descargarExcel()">
            <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel (.xlsx)
          </button>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">{{ titulo() }}</span>
        <span class="badge bg-primary">{{ rows().length }} registros</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Categoría / Tipo</th>
              <th>Ubicación / Detalle</th>
              <th>Fecha / Estado</th>
            </tr>
          </thead>
          <tbody>
            @for (r of rows(); track $index) {
              <tr>
                <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ r.codigo || r.codigo_producto }}</span></td>
                <td>{{ r.nombre || r.producto_nombre }}</td>
                <td class="small">{{ r.categoria_nombre || r.tipo_movimiento || r.tipo_mantenimiento || '-' }}</td>
                <td class="small">{{ r.ubicacion_nombre || r.ubicacion_nueva_texto || r.descripcion_dano || r.motivo_baja || '-' }}</td>
                <td class="small">{{ r.estatus_administrativo || r.estado_mantenimiento || r.fecha_movimiento || r.fecha_baja || '-' }}</td>
              </tr>
            } @empty {
              <tr><td colspan="5" class="text-center text-muted py-4">Sin registros para el reporte seleccionado.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioReportesComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  tipo = 'GENERAL';
  filtros = { id_categoria: '', id_ubicacion: '', id_responsable: '' };

  readonly titulo = signal('Inventario General de Activos Escolares');
  readonly rows = signal<any[]>([]);
  readonly categorias = signal<InventarioCategoria[]>([]);
  readonly ubicaciones = signal<InventarioUbicacion[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);

  ngOnInit(): void {
    this.inv.listCategorias().subscribe({ next: (r) => this.categorias.set(r.data.items ?? []) });
    this.inv.listUbicaciones().subscribe({ next: (r) => this.ubicaciones.set(r.data.items ?? []) });
    this.inv.listResponsables().subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });
    this.consultar();
  }

  consultar(): void {
    this.inv.getReporteDatos(this.tipo, this.filtros).subscribe({
      next: (res) => {
        this.titulo.set(res.data.titulo);
        this.rows.set(res.data.rows ?? []);
      },
    });
  }

  descargarPdf(): void {
    this.inv.downloadPdf(this.tipo, this.filtros).subscribe({
      next: (blob) => triggerBlobDownload(blob, `inventario_${this.tipo.toLowerCase()}.pdf`, true),
      error: () => this.notify.error('No se pudo generar el PDF.'),
    });
  }

  descargarExcel(): void {
    this.inv.downloadExcel(this.tipo, this.filtros).subscribe({
      next: (blob) => triggerBlobDownload(blob, `inventario_${this.tipo.toLowerCase()}.xlsx`, false),
      error: () => this.notify.error('No se pudo exportar el archivo Excel.'),
    });
  }
}
