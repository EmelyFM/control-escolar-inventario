import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  InventarioMovimiento,
  InventarioProducto,
  InventarioResponsable,
  InventarioUbicacion,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-movimientos',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Movimientos de Inventario</h4>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Registrar Nuevo Movimiento</div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label small">Artículo *</label>
          <select class="form-select" [(ngModel)]="form.id_producto">
            <option [ngValue]="0">Selecciona artículo...</option>
            @for (p of productos(); track p.id_producto) {
              @if (p.estatus_administrativo !== 'DADO_DE_BAJA') {
                <option [ngValue]="p.id_producto">{{ p.codigo }} — {{ p.nombre }}</option>
              }
            }
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small">Tipo de Movimiento *</label>
          <select class="form-select" [(ngModel)]="form.tipo_movimiento">
            <option value="CAMBIO_UBICACION">CAMBIO DE UBICACIÓN</option>
            <option value="CAMBIO_RESPONSABLE">CAMBIO DE RESPONSABLE</option>
            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
            <option value="ENTRADA">ENTRADA</option>
            <option value="SALIDA">SALIDA</option>
            <option value="DEVOLUCION">DEVOLUCIÓN</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small">Nueva Ubicación</label>
          <select class="form-select" [(ngModel)]="form.id_ubicacion_nueva">
            <option [ngValue]="0">Conservar ubicación actual</option>
            @for (u of ubicaciones(); track u.id_ubicacion) {
              <option [ngValue]="u.id_ubicacion">{{ u.etiqueta_completa || (u.edificio + ' → ' + u.area) }}</option>
            }
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small">Nuevo Responsable</label>
          <select class="form-select" [(ngModel)]="form.id_responsable_nuevo">
            <option [ngValue]="0">Conservar / Sin cambio</option>
            @for (r of responsables(); track r.id_responsable) {
              <option [ngValue]="r.id_responsable">{{ r.nombre_completo }}</option>
            }
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small">Motivo *</label>
          <input class="form-control" [(ngModel)]="form.motivo" placeholder="Ej. Reubicación a Aula 3" />
        </div>
        <div class="col-md-4">
          <label class="form-label small">Observaciones</label>
          <input class="form-control" [(ngModel)]="form.observaciones" />
        </div>
        <div class="col-12">
          <button class="btn btn-primary btn-sm" (click)="registrar()">Registrar Movimiento</button>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body row g-2 pb-2">
        <div class="col-md-4">
          <input class="form-control form-control-sm" [(ngModel)]="filtros.q" (ngModelChange)="load()" placeholder="Buscar código, artículo o motivo..." />
        </div>
        <div class="col-md-3">
          <select class="form-select form-select-sm" [(ngModel)]="filtros.tipo_movimiento" (ngModelChange)="load()">
            <option value="">Todos los tipos</option>
            <option value="ENTRADA">ENTRADA</option>
            <option value="SALIDA">SALIDA</option>
            <option value="CAMBIO_UBICACION">CAMBIO_UBICACION</option>
            <option value="CAMBIO_RESPONSABLE">CAMBIO_RESPONSABLE</option>
            <option value="DEVOLUCION">DEVOLUCION</option>
            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
            <option value="CAMBIO_ESTATUS">CAMBIO_ESTATUS</option>
          </select>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Tipo</th>
              <th>Ubicación Anterior</th>
              <th>Ubicación Nueva</th>
              <th>Resp. Anterior → Nuevo</th>
              <th>Fecha</th>
              <th>Motivo</th>
            </tr>
          </thead>
          <tbody>
            @for (m of items(); track m.id_movimiento) {
              <tr>
                <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ m.codigo_producto }}</span></td>
                <td>{{ m.producto_nombre }}</td>
                <td><span class="badge bg-secondary">{{ m.tipo_movimiento }}</span></td>
                <td class="small">{{ m.ubicacion_anterior_texto || '-' }}</td>
                <td class="small">{{ m.ubicacion_nueva_texto || '-' }}</td>
                <td class="small">{{ m.responsable_anterior_texto || '-' }} → {{ m.responsable_nuevo_texto || '-' }}</td>
                <td class="small">{{ m.fecha_movimiento }}</td>
                <td class="small">{{ m.motivo }}</td>
              </tr>
            } @empty {
              <tr><td colspan="8" class="text-center text-muted py-3">Sin movimientos registrados.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioMovimientosComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioMovimiento[]>([]);
  readonly productos = signal<InventarioProducto[]>([]);
  readonly ubicaciones = signal<InventarioUbicacion[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);

  filtros = { q: '', tipo_movimiento: '' };
  form = {
    id_producto: 0,
    tipo_movimiento: 'CAMBIO_UBICACION',
    id_ubicacion_nueva: 0,
    id_responsable_nuevo: 0,
    motivo: '',
    observaciones: '',
  };

  ngOnInit(): void {
    this.inv.listProductos().subscribe({ next: (r) => this.productos.set(r.data.items ?? []) });
    this.inv.listUbicaciones(true).subscribe({ next: (r) => this.ubicaciones.set(r.data.items ?? []) });
    this.inv.listResponsables('ACTIVO').subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });
    this.load();
  }

  load(): void {
    this.inv.listMovimientos(this.filtros).subscribe({ next: (r) => this.items.set(r.data.items ?? []) });
  }

  registrar(): void {
    if (this.form.id_producto <= 0 || !this.form.motivo.trim()) {
      this.notify.warning('Selecciona el artículo e indica el motivo.');
      return;
    }
    const payload: any = {
      id_producto: this.form.id_producto,
      tipo_movimiento: this.form.tipo_movimiento,
      motivo: this.form.motivo,
      observaciones: this.form.observaciones,
    };
    if (this.form.id_ubicacion_nueva > 0) payload.id_ubicacion_nueva = this.form.id_ubicacion_nueva;
    if (this.form.id_responsable_nuevo > 0) payload.id_responsable_nuevo = this.form.id_responsable_nuevo;

    this.inv.createMovimiento(payload).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.form = {
          id_producto: 0,
          tipo_movimiento: 'CAMBIO_UBICACION',
          id_ubicacion_nueva: 0,
          id_responsable_nuevo: 0,
          motivo: '',
          observaciones: '',
        };
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al registrar movimiento.'),
    });
  }
}
