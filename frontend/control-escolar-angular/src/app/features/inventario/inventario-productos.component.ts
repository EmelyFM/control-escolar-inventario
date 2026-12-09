import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { environment } from '../../../environments/environment';
import {
  InventarioCategoria,
  InventarioMovimiento,
  InventarioProducto,
  InventarioResponsable,
  InventarioUbicacion,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-productos',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Catálogo de Productos / Activos</h4>
      <a routerLink="/inventario/productos/nuevo" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Artículo
      </a>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label small mb-1">Buscar</label>
          <input class="form-control form-control-sm" [(ngModel)]="filtros.q" (ngModelChange)="load()" placeholder="Código, nombre, marca, serie..." />
        </div>
        <div class="col-md-2">
          <label class="form-label small mb-1">Categoría</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_categoria" (ngModelChange)="load()">
            <option value="">Todas</option>
            @for (c of categorias(); track c.id_categoria) {
              <option [value]="c.id_categoria">{{ c.nombre }}</option>
            }
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small mb-1">Ubicación</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_ubicacion" (ngModelChange)="load()">
            <option value="">Todas</option>
            @for (u of ubicaciones(); track u.id_ubicacion) {
              <option [value]="u.id_ubicacion">{{ u.edificio }} - {{ u.area }}</option>
            }
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small mb-1">Responsable</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.id_responsable" (ngModelChange)="load()">
            <option value="">Todos</option>
            @for (r of responsables(); track r.id_responsable) {
              <option [value]="r.id_responsable">{{ r.nombre_completo }}</option>
            }
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small mb-1">Estatus Administrativo</label>
          <select class="form-select form-select-sm" [(ngModel)]="filtros.estatus_administrativo" (ngModelChange)="load()">
            <option value="">Todos</option>
            <option value="ACTIVO">ACTIVO</option>
            <option value="INACTIVO">INACTIVO</option>
            <option value="EN_REPARACION">EN REPARACIÓN</option>
            <option value="DADO_DE_BAJA">DADO DE BAJA</option>
            <option value="EXTRAVIADO">EXTRAVIADO</option>
          </select>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Categoría</th>
              <th>Ubicación Actual</th>
              <th>Responsable</th>
              <th>Estado Físico</th>
              <th>Estatus</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            @for (p of paginados(); track p.id_producto) {
              <tr>
                <td><span class="badge bg-primary-subtle text-primary-emphasis fw-semibold">{{ p.codigo }}</span></td>
                <td>
                  <div class="fw-semibold">{{ p.nombre }}</div>
                  <small class="text-muted">{{ formatMeta(p) }}</small>
                </td>
                <td>{{ p.categoria_nombre }}</td>
                <td class="small">{{ p.ubicacion_nombre }}</td>
                <td class="small">{{ p.responsable_nombre || 'Sin asignar' }}</td>
                <td><span class="badge bg-light text-dark border">{{ p.estado_fisico }}</span></td>
                <td>
                  <span
                    class="badge"
                    [class.bg-success]="p.estatus_administrativo === 'ACTIVO'"
                    [class.bg-secondary]="p.estatus_administrativo === 'INACTIVO'"
                    [class.bg-warning]="p.estatus_administrativo === 'EN_REPARACION'"
                    [class.bg-danger]="p.estatus_administrativo === 'DADO_DE_BAJA'"
                    [class.bg-dark]="p.estatus_administrativo === 'EXTRAVIADO'"
                  >
                    {{ p.estatus_administrativo }}
                  </span>
                </td>
                <td class="text-end text-nowrap">
                  <button class="btn btn-outline-info btn-sm me-1" title="Ver detalle" (click)="verDetalle(p)">
                    <i class="bi bi-eye"></i>
                  </button>
                  <a [routerLink]="['/inventario/productos/editar', p.id_producto]" class="btn btn-outline-primary btn-sm me-1" title="Editar">
                    <i class="bi bi-pencil"></i>
                  </a>
                  @if (p.estatus_administrativo !== 'DADO_DE_BAJA') {
                    <button class="btn btn-outline-warning btn-sm" title="Cambiar estatus" (click)="abrirEstatus(p)">
                      <i class="bi bi-arrow-repeat"></i>
                    </button>
                  }
                </td>
              </tr>
            } @empty {
              <tr><td colspan="8" class="text-center text-muted py-4">No se encontraron artículos con los filtros aplicados.</td></tr>
            }
          </tbody>
        </table>
      </div>
      @if (totalPages() > 1) {
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
          <small class="text-muted">Página {{ page() }} de {{ totalPages() }} ({{ items().length }} registros)</small>
          <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-secondary" [disabled]="page() <= 1" (click)="page.set(page() - 1)">Anterior</button>
            <button class="btn btn-outline-secondary" [disabled]="page() >= totalPages()" (click)="page.set(page() + 1)">Siguiente</button>
          </div>
        </div>
      }
    </div>

    @if (estatusTarget(); as t) {
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Cambiar Estatus: {{ t.codigo }} — {{ t.nombre }}</span>
          <button class="btn btn-sm btn-outline-secondary" (click)="estatusTarget.set(null)">Cerrar</button>
        </div>
        <div class="card-body row g-3">
          <div class="col-md-3">
            <label class="form-label small">Estatus Administrativo</label>
            <select class="form-select form-select-sm" [(ngModel)]="estatusForm.estatus_administrativo">
              <option value="ACTIVO">ACTIVO</option>
              <option value="INACTIVO">INACTIVO</option>
              <option value="EN_REPARACION">EN REPARACIÓN</option>
              <option value="EXTRAVIADO">EXTRAVIADO</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small">Estado Físico</label>
            <select class="form-select form-select-sm" [(ngModel)]="estatusForm.estado_fisico">
              <option value="NUEVO">NUEVO</option>
              <option value="BUENO">BUENO</option>
              <option value="REGULAR">REGULAR</option>
              <option value="DANADO">DAÑADO</option>
              <option value="EN_REPARACION">EN REPARACIÓN</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small">Motivo del cambio *</label>
            <input class="form-control form-control-sm" [(ngModel)]="estatusForm.motivo" />
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-warning btn-sm w-100" (click)="guardarEstatus()">Actualizar</button>
          </div>
        </div>
      </div>
    }

    @if (detalle(); as d) {
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Detalle de Activo: {{ d.item.codigo }} — {{ d.item.nombre }}</span>
          <button class="btn btn-sm btn-outline-secondary" (click)="detalle.set(null)">Cerrar</button>
        </div>
        <div class="card-body">
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <p class="mb-1"><strong>Categoría:</strong> {{ d.item.categoria_nombre }}</p>
              <p class="mb-1"><strong>Ubicación:</strong> {{ d.item.ubicacion_nombre }}</p>
              <p class="mb-1"><strong>Responsable:</strong> {{ d.item.responsable_nombre || 'Sin asignar' }}</p>
              <p class="mb-1"><strong>Costo:</strong> \${{ d.item.costo_adquisicion }} | <strong>Adquisición:</strong> {{ d.item.fecha_adquisicion || '-' }}</p>
              <p class="mb-1"><strong>Descripción:</strong> {{ d.item.descripcion || '-' }}</p>
              <p class="mb-0"><strong>Observaciones:</strong> {{ d.item.observaciones || '-' }}</p>
            </div>
            @if (d.item.fotografia) {
              <div class="col-md-4 text-end">
                <img [src]="fotoUrl(d.item.fotografia)" alt="Foto del artículo" class="img-thumbnail" style="max-height: 150px;" />
              </div>
            }
          </div>
          <h6 class="fw-semibold">Historial de Movimientos</h6>
          <div class="table-responsive">
            <table class="table table-sm mb-0">
              <thead class="table-light">
                <tr>
                  <th>Fecha</th>
                  <th>Tipo</th>
                  <th>Ubicación Nueva</th>
                  <th>Responsable Nuevo</th>
                  <th>Motivo</th>
                </tr>
              </thead>
              <tbody>
                @for (m of d.movimientos; track m.id_movimiento) {
                  <tr>
                    <td>{{ m.fecha_movimiento }}</td>
                    <td><span class="badge bg-secondary">{{ m.tipo_movimiento }}</span></td>
                    <td>{{ m.ubicacion_nueva_texto || '-' }}</td>
                    <td>{{ m.responsable_nuevo_texto || 'Sin asignar' }}</td>
                    <td>{{ m.motivo }}</td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        </div>
      </div>
    }
  `,
})
export class InventarioProductosComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioProducto[]>([]);
  readonly categorias = signal<InventarioCategoria[]>([]);
  readonly ubicaciones = signal<InventarioUbicacion[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);
  readonly page = signal(1);
  readonly pageSize = 10;

  readonly detalle = signal<{ item: InventarioProducto; movimientos: InventarioMovimiento[] } | null>(null);
  readonly estatusTarget = signal<InventarioProducto | null>(null);
  estatusForm = { estatus_administrativo: 'ACTIVO', estado_fisico: 'BUENO', motivo: '' };

  filtros = {
    q: '',
    id_categoria: '',
    id_ubicacion: '',
    id_responsable: '',
    estatus_administrativo: '',
  };

  readonly totalPages = computed(() => Math.max(1, Math.ceil(this.items().length / this.pageSize)));
  readonly paginados = computed(() => {
    const start = (this.page() - 1) * this.pageSize;
    return this.items().slice(start, start + this.pageSize);
  });

  ngOnInit(): void {
    this.inv.listCategorias().subscribe({ next: (r) => this.categorias.set(r.data.items ?? []) });
    this.inv.listUbicaciones().subscribe({ next: (r) => this.ubicaciones.set(r.data.items ?? []) });
    this.inv.listResponsables().subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });
    this.load();
  }

  load(): void {
    this.inv.listProductos(this.filtros).subscribe({
      next: (res) => {
        this.items.set(res.data.items ?? []);
        this.page.set(1);
      },
    });
  }

  verDetalle(p: InventarioProducto): void {
    this.inv.showProducto(p.id_producto).subscribe({ next: (res) => this.detalle.set(res.data) });
  }

  abrirEstatus(p: InventarioProducto): void {
    this.estatusTarget.set(p);
    this.estatusForm = {
      estatus_administrativo: p.estatus_administrativo,
      estado_fisico: p.estado_fisico,
      motivo: '',
    };
  }

  guardarEstatus(): void {
    const target = this.estatusTarget();
    if (!target || !this.estatusForm.motivo.trim()) {
      this.notify.warning('El motivo del cambio es obligatorio.');
      return;
    }
    this.inv.cambiarEstatusProducto(target.id_producto, this.estatusForm).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.estatusTarget.set(null);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al actualizar estatus.'),
    });
  }

  fotoUrl(path: string): string {
    return `${environment.apiUrl.replace(/\/api\/v1$/, '')}/${path}`;
  }

  formatMeta(p: InventarioProducto): string {
    return [p.marca, p.modelo, p.numero_serie ? `S/N: ${p.numero_serie}` : ''].filter(Boolean).join(' · ');
  }
}
