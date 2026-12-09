import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { EstadoFisico, InventarioBaja, InventarioProducto } from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-bajas',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <h4 class="fw-bold mb-3" style="color: #1B396A;">Bajas de Artículos (Con Historial Conservado)</h4>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Registrar Baja Definitiva</div>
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
        <div class="col-md-3">
          <label class="form-label small">Fecha de Baja *</label>
          <input type="date" class="form-control" [(ngModel)]="form.fecha_baja" />
        </div>
        <div class="col-md-3">
          <label class="form-label small">Estado Físico *</label>
          <select class="form-select" [(ngModel)]="form.estado_fisico">
            <option value="DANADO">DAÑADO</option>
            <option value="REGULAR">REGULAR</option>
            <option value="BUENO">BUENO</option>
            <option value="EN_REPARACION">EN REPARACIÓN</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label small">Motivo de la Baja *</label>
          <input class="form-control" [(ngModel)]="form.motivo_baja" placeholder="Ej. Daño irreparable / obsolescencia" />
        </div>
        <div class="col-md-4">
          <label class="form-label small">Observaciones</label>
          <input class="form-control" [(ngModel)]="form.observaciones" />
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button class="btn btn-danger w-100" (click)="registrarBaja()">Dar de Baja</button>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Historial de Bajas Autorizadas</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Artículo</th>
              <th>Categoría</th>
              <th>Estado Físico</th>
              <th>Fecha Baja</th>
              <th>Motivo</th>
              <th>Autorizó</th>
            </tr>
          </thead>
          <tbody>
            @for (b of items(); track b.id_baja) {
              <tr>
                <td><span class="badge bg-danger-subtle text-danger-emphasis">{{ b.codigo_producto }}</span></td>
                <td>{{ b.producto_nombre }}</td>
                <td>{{ b.categoria_nombre }}</td>
                <td><span class="badge bg-light text-dark border">{{ b.estado_fisico }}</span></td>
                <td class="small">{{ b.fecha_baja }}</td>
                <td class="small">{{ b.motivo_baja }}</td>
                <td class="small">{{ b.autorizado_por_nombre }}</td>
              </tr>
            } @empty {
              <tr><td colspan="7" class="text-center text-muted py-3">Sin bajas registradas.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioBajasComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioBaja[]>([]);
  readonly productos = signal<InventarioProducto[]>([]);

  form: {
    id_producto: number;
    motivo_baja: string;
    fecha_baja: string;
    estado_fisico: EstadoFisico;
    observaciones: string;
  } = {
    id_producto: 0,
    motivo_baja: '',
    fecha_baja: new Date().toISOString().slice(0, 10),
    estado_fisico: 'DANADO',
    observaciones: '',
  };

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.inv.listProductos().subscribe({ next: (r) => this.productos.set(r.data.items ?? []) });
    this.inv.listBajas().subscribe({ next: (r) => this.items.set(r.data.items ?? []) });
  }

  async registrarBaja(): Promise<void> {
    if (this.form.id_producto <= 0 || !this.form.motivo_baja.trim()) {
      this.notify.warning('Selecciona el artículo e indica el motivo de la baja.');
      return;
    }

    const ok = await this.notify.confirm(
      'El artículo quedará en estatus DADO_DE_BAJA conservando su historial y código único.',
      'Confirmar baja definitiva',
      'Sí, dar de baja'
    );
    if (!ok) return;

    this.inv.createBaja(this.form).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.form = {
          id_producto: 0,
          motivo_baja: '',
          fecha_baja: new Date().toISOString().slice(0, 10),
          estado_fisico: 'DANADO',
          observaciones: '',
        };
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al registrar la baja.'),
    });
  }
}
