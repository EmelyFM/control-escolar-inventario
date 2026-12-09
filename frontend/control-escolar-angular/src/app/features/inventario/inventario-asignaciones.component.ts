import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import {
  InventarioAsignacion,
  InventarioProducto,
  InventarioResponsable,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-asignaciones',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Asignación de Resguardos</h4>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Asignar Artículo a Responsable</div>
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
          <label class="form-label small">Responsable Activo *</label>
          <select class="form-select" [(ngModel)]="form.id_responsable">
            <option [ngValue]="0">Selecciona responsable...</option>
            @for (r of responsables(); track r.id_responsable) {
              <option [ngValue]="r.id_responsable">{{ r.nombre_completo }} ({{ r.cargo }})</option>
            }
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label small">Motivo *</label>
          <input class="form-control" [(ngModel)]="form.motivo" placeholder="Ej. Resguardo para aula o laboratorio" />
        </div>
        <div class="col-md-10">
          <label class="form-label small">Observaciones</label>
          <input class="form-control" [(ngModel)]="form.observaciones" />
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-primary w-100" (click)="asignar()">Asignar</button>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Historial de Asignaciones</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Responsable</th>
              <th>Cargo</th>
              <th>Fecha Asignación</th>
              <th>Fecha Fin</th>
              <th>Estado</th>
              <th>Motivo</th>
            </tr>
          </thead>
          <tbody>
            @for (a of items(); track a.id_asignacion) {
              <tr>
                <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ a.producto_codigo }}</span></td>
                <td>{{ a.producto_nombre }}</td>
                <td class="fw-semibold">{{ a.responsable_nombre }}</td>
                <td class="small">{{ a.cargo }}</td>
                <td class="small">{{ a.fecha_asignacion }}</td>
                <td class="small">{{ a.fecha_fin || '-' }}</td>
                <td>
                  <span class="badge" [class.bg-success]="a.activa == 1" [class.bg-secondary]="a.activa != 1">
                    {{ a.activa == 1 ? 'Vigente' : 'Histórica' }}
                  </span>
                </td>
                <td class="small">{{ a.motivo || '-' }}</td>
              </tr>
            } @empty {
              <tr><td colspan="8" class="text-center text-muted py-3">No hay asignaciones registradas.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioAsignacionesComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioAsignacion[]>([]);
  readonly productos = signal<InventarioProducto[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);

  form = { id_producto: 0, id_responsable: 0, motivo: '', observaciones: '' };

  ngOnInit(): void {
    this.inv.listProductos().subscribe({ next: (r) => this.productos.set(r.data.items ?? []) });
    this.inv.listResponsables('ACTIVO').subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });
    this.load();
  }

  load(): void {
    this.inv.listAsignaciones().subscribe({ next: (r) => this.items.set(r.data.items ?? []) });
  }

  asignar(): void {
    if (this.form.id_producto <= 0 || this.form.id_responsable <= 0) {
      this.notify.warning('Selecciona artículo y responsable.');
      return;
    }
    this.inv.createAsignacion(this.form).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.form = { id_producto: 0, id_responsable: 0, motivo: '', observaciones: '' };
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al asignar.'),
    });
  }
}
