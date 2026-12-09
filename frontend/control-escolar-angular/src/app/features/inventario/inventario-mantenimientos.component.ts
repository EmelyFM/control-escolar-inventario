import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  EstadoMantenimiento,
  InventarioMantenimiento,
  InventarioProducto,
  InventarioResponsable,
  TipoMantenimiento,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-mantenimientos',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Mantenimiento y Reparaciones</h4>
      <button class="btn btn-primary btn-sm" (click)="nuevo()">
        <i class="bi bi-wrench-adjustable me-1"></i>Registrar Mantenimiento
      </button>
    </div>

    @if (showForm()) {
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">{{ editId() ? 'Actualizar Mantenimiento' : 'Nuevo Reporte de Mantenimiento' }}</div>
        <div class="card-body row g-3">
          <div class="col-md-4">
            <label class="form-label small">Artículo *</label>
            <select class="form-select" [(ngModel)]="form.id_producto" [disabled]="!!editId()">
              <option [ngValue]="0">Selecciona artículo...</option>
              @for (p of productos(); track p.id_producto) {
                @if (p.estatus_administrativo !== 'DADO_DE_BAJA') {
                  <option [ngValue]="p.id_producto">{{ p.codigo }} — {{ p.nombre }}</option>
                }
              }
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small">Tipo *</label>
            <select class="form-select" [(ngModel)]="form.tipo_mantenimiento">
              <option value="CORRECTIVO">CORRECTIVO</option>
              <option value="PREVENTIVO">PREVENTIVO</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small">Estado *</label>
            <select class="form-select" [(ngModel)]="form.estado_mantenimiento">
              <option value="PENDIENTE">PENDIENTE</option>
              <option value="EN_PROCESO">EN PROCESO</option>
              <option value="FINALIZADO">FINALIZADO</option>
              <option value="CANCELADO">CANCELADO</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small">Fecha Reporte *</label>
            <input type="date" class="form-control" [(ngModel)]="form.fecha_reporte" />
          </div>
          <div class="col-md-2">
            <label class="form-label small">Costo (MXN)</label>
            <input type="number" min="0" step="0.01" class="form-control" [(ngModel)]="form.costo" />
          </div>
          <div class="col-md-4">
            <label class="form-label small">Responsable</label>
            <select class="form-select" [(ngModel)]="form.id_responsable">
              <option [ngValue]="0">Sin asignar</option>
              @for (r of responsables(); track r.id_responsable) {
                <option [ngValue]="r.id_responsable">{{ r.nombre_completo }}</option>
              }
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small">Fecha Finalización</label>
            <input type="date" class="form-control" [(ngModel)]="form.fecha_finalizacion" />
          </div>
          <div class="col-md-6">
            <label class="form-label small">Descripción del daño / servicio *</label>
            <input class="form-control" [(ngModel)]="form.descripcion_dano" />
          </div>
          <div class="col-12">
            <label class="form-label small">Observaciones</label>
            <input class="form-control" [(ngModel)]="form.observaciones" />
          </div>
          <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary btn-sm" (click)="guardar()">Guardar</button>
            <button class="btn btn-outline-secondary btn-sm" (click)="showForm.set(false)">Cancelar</button>
          </div>
        </div>
      </div>
    }

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Tipo</th>
              <th>Descripción del daño</th>
              <th>F. Reporte</th>
              <th>F. Fin</th>
              <th>Costo</th>
              <th>Estado</th>
              <th class="text-end">Acción</th>
            </tr>
          </thead>
          <tbody>
            @for (m of items(); track m.id_mantenimiento) {
              <tr>
                <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ m.codigo_producto }}</span></td>
                <td>{{ m.producto_nombre }}</td>
                <td><span class="badge bg-light text-dark border">{{ m.tipo_mantenimiento }}</span></td>
                <td class="small">{{ m.descripcion_dano }}</td>
                <td class="small">{{ m.fecha_reporte }}</td>
                <td class="small">{{ m.fecha_finalizacion || '-' }}</td>
                <td>\${{ m.costo }}</td>
                <td>
                  <span
                    class="badge"
                    [class.bg-warning]="m.estado_mantenimiento === 'PENDIENTE' || m.estado_mantenimiento === 'EN_PROCESO'"
                    [class.bg-success]="m.estado_mantenimiento === 'FINALIZADO'"
                    [class.bg-secondary]="m.estado_mantenimiento === 'CANCELADO'"
                  >
                    {{ m.estado_mantenimiento }}
                  </span>
                </td>
                <td class="text-end">
                  <button class="btn btn-outline-primary btn-sm" (click)="editar(m)"><i class="bi bi-pencil"></i></button>
                </td>
              </tr>
            } @empty {
              <tr><td colspan="9" class="text-center text-muted py-3">Sin mantenimientos registrados.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioMantenimientosComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioMantenimiento[]>([]);
  readonly productos = signal<InventarioProducto[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);
  readonly showForm = signal(false);
  readonly editId = signal<number | null>(null);

  form: {
    id_producto: number;
    descripcion_dano: string;
    fecha_reporte: string;
    id_responsable: number;
    tipo_mantenimiento: TipoMantenimiento;
    costo: number;
    estado_mantenimiento: EstadoMantenimiento;
    fecha_finalizacion: string;
    observaciones: string;
  } = {
    id_producto: 0,
    descripcion_dano: '',
    fecha_reporte: new Date().toISOString().slice(0, 10),
    id_responsable: 0,
    tipo_mantenimiento: 'CORRECTIVO',
    costo: 0,
    estado_mantenimiento: 'PENDIENTE',
    fecha_finalizacion: '',
    observaciones: '',
  };

  ngOnInit(): void {
    this.inv.listProductos().subscribe({ next: (r) => this.productos.set(r.data.items ?? []) });
    this.inv.listResponsables().subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });
    this.load();
  }

  load(): void {
    this.inv.listMantenimientos().subscribe({ next: (r) => this.items.set(r.data.items ?? []) });
  }

  nuevo(): void {
    this.editId.set(null);
    this.form = {
      id_producto: 0,
      descripcion_dano: '',
      fecha_reporte: new Date().toISOString().slice(0, 10),
      id_responsable: 0,
      tipo_mantenimiento: 'CORRECTIVO',
      costo: 0,
      estado_mantenimiento: 'PENDIENTE',
      fecha_finalizacion: '',
      observaciones: '',
    };
    this.showForm.set(true);
  }

  editar(m: InventarioMantenimiento): void {
    this.editId.set(m.id_mantenimiento);
    this.form = {
      id_producto: m.id_producto,
      descripcion_dano: m.descripcion_dano,
      fecha_reporte: m.fecha_reporte,
      id_responsable: Number(m.id_responsable ?? 0),
      tipo_mantenimiento: m.tipo_mantenimiento,
      costo: Number(m.costo ?? 0),
      estado_mantenimiento: m.estado_mantenimiento,
      fecha_finalizacion: m.fecha_finalizacion ?? '',
      observaciones: m.observaciones ?? '',
    };
    this.showForm.set(true);
  }

  guardar(): void {
    if ((!this.editId() && this.form.id_producto <= 0) || !this.form.descripcion_dano.trim()) {
      this.notify.warning('Selecciona el artículo y describe el daño o servicio.');
      return;
    }

    const payload: any = { ...this.form, id_responsable: this.form.id_responsable > 0 ? this.form.id_responsable : null };
    const id = this.editId();
    const obs = id ? this.inv.updateMantenimiento(id, payload) : this.inv.createMantenimiento(payload);

    obs.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.showForm.set(false);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al guardar mantenimiento.'),
    });
  }
}
