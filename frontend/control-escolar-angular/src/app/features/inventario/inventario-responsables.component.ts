import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { InventarioProducto, InventarioResponsable } from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-responsables',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Responsables de Resguardo</h4>
      <button class="btn btn-primary btn-sm" (click)="nuevo()">
        <i class="bi bi-person-plus me-1"></i>Nuevo Responsable
      </button>
    </div>

    @if (showForm()) {
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">{{ editId() ? 'Editar Responsable' : 'Registrar Responsable' }}</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small">Nombre completo *</label>
              <input class="form-control" [(ngModel)]="form.nombre_completo" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Departamento *</label>
              <input class="form-control" [(ngModel)]="form.departamento" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Cargo *</label>
              <input class="form-control" [(ngModel)]="form.cargo" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Correo electrónico</label>
              <input type="email" class="form-control" [(ngModel)]="form.correo" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Teléfono</label>
              <input class="form-control" [(ngModel)]="form.telefono" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Estado</label>
              <select class="form-select" [(ngModel)]="form.estado">
                <option value="ACTIVO">ACTIVO</option>
                <option value="INACTIVO">INACTIVO</option>
              </select>
            </div>
          </div>
          <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary btn-sm" (click)="guardar()">Guardar</button>
            <button class="btn btn-outline-secondary btn-sm" (click)="showForm.set(false)">Cancelar</button>
          </div>
        </div>
      </div>
    }

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body pb-2">
        <input
          class="form-control form-control-sm"
          style="max-width: 320px;"
          placeholder="Buscar responsable..."
          [ngModel]="filtro()"
          (ngModelChange)="filtro.set($event)"
        />
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nombre</th>
              <th>Departamento</th>
              <th>Cargo</th>
              <th>Contacto</th>
              <th class="text-center">Artículos</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            @for (r of filtrados(); track r.id_responsable) {
              <tr>
                <td class="fw-semibold">{{ r.nombre_completo }}</td>
                <td>{{ r.departamento }}</td>
                <td>{{ r.cargo }}</td>
                <td class="small">{{ r.correo || '-' }} {{ r.telefono ? '· ' + r.telefono : '' }}</td>
                <td class="text-center">
                  <button class="btn btn-sm btn-outline-info" (click)="verResguardo(r)">
                    {{ r.total_productos ?? 0 }} artículos
                  </button>
                </td>
                <td class="text-center">
                  <span class="badge" [class.bg-success]="r.estado === 'ACTIVO'" [class.bg-secondary]="r.estado !== 'ACTIVO'">
                    {{ r.estado }}
                  </span>
                </td>
                <td class="text-end">
                  <button class="btn btn-outline-primary btn-sm me-1" (click)="editar(r)"><i class="bi bi-pencil"></i></button>
                  <button class="btn btn-outline-danger btn-sm" (click)="eliminar(r)"><i class="bi bi-trash"></i></button>
                </td>
              </tr>
            } @empty {
              <tr><td colspan="7" class="text-center text-muted py-3">Sin responsables registrados.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>

    @if (resguardoSeleccionado(); as sel) {
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Artículos bajo resguardo de: {{ sel.item.nombre_completo }}</span>
          <button class="btn btn-sm btn-outline-secondary" (click)="resguardoSeleccionado.set(null)">Cerrar</button>
        </div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead class="table-light">
              <tr>
                <th>Código</th>
                <th>Artículo</th>
                <th>Categoría</th>
                <th>Ubicación</th>
                <th>Estado Físico</th>
                <th>Estatus</th>
              </tr>
            </thead>
            <tbody>
              @for (p of sel.productos; track p.id_producto) {
                <tr>
                  <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ p.codigo }}</span></td>
                  <td>{{ p.nombre }}</td>
                  <td>{{ p.categoria_nombre }}</td>
                  <td>{{ p.ubicacion_nombre }}</td>
                  <td>{{ p.estado_fisico }}</td>
                  <td>{{ p.estatus_administrativo }}</td>
                </tr>
              } @empty {
                <tr><td colspan="6" class="text-center text-muted py-3">No tiene artículos asignados actualmente.</td></tr>
              }
            </tbody>
          </table>
        </div>
      </div>
    }
  `,
})
export class InventarioResponsablesComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioResponsable[]>([]);
  readonly filtro = signal('');
  readonly showForm = signal(false);
  readonly editId = signal<number | null>(null);
  readonly resguardoSeleccionado = signal<{ item: InventarioResponsable; productos: InventarioProducto[] } | null>(null);

  form: {
    nombre_completo: string;
    departamento: string;
    cargo: string;
    correo: string;
    telefono: string;
    estado: 'ACTIVO' | 'INACTIVO';
  } = {
    nombre_completo: '',
    departamento: '',
    cargo: '',
    correo: '',
    telefono: '',
    estado: 'ACTIVO',
  };

  readonly filtrados = computed(() => {
    const q = this.filtro().toLowerCase().trim();
    return q
      ? this.items().filter((r) => `${r.nombre_completo} ${r.departamento} ${r.cargo}`.toLowerCase().includes(q))
      : this.items();
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.inv.listResponsables().subscribe({ next: (res) => this.items.set(res.data.items ?? []) });
  }

  nuevo(): void {
    this.editId.set(null);
    this.form = { nombre_completo: '', departamento: '', cargo: '', correo: '', telefono: '', estado: 'ACTIVO' };
    this.showForm.set(true);
  }

  editar(r: InventarioResponsable): void {
    this.editId.set(r.id_responsable);
    this.form = {
      nombre_completo: r.nombre_completo,
      departamento: r.departamento,
      cargo: r.cargo,
      correo: r.correo ?? '',
      telefono: r.telefono ?? '',
      estado: r.estado,
    };
    this.showForm.set(true);
  }

  guardar(): void {
    if (!this.form.nombre_completo.trim() || !this.form.departamento.trim() || !this.form.cargo.trim()) {
      this.notify.warning('Nombre completo, departamento y cargo son obligatorios.');
      return;
    }
    const id = this.editId();
    const obs = id ? this.inv.updateResponsable(id, this.form) : this.inv.createResponsable(this.form);
    obs.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.showForm.set(false);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al guardar responsable.'),
    });
  }

  verResguardo(r: InventarioResponsable): void {
    this.inv.showResponsable(r.id_responsable).subscribe({
      next: (res) => this.resguardoSeleccionado.set(res.data),
    });
  }

  async eliminar(r: InventarioResponsable): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar al responsable "${r.nombre_completo}"?`, 'Confirmar');
    if (!ok) return;
    this.inv.deleteResponsable(r.id_responsable).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'No se pudo eliminar.'),
    });
  }
}
