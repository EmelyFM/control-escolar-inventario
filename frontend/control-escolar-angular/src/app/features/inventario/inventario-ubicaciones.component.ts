import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { InventarioUbicacion } from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-ubicaciones',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Ubicaciones del Plantel</h4>
      <button class="btn btn-primary btn-sm" (click)="nueva()">
        <i class="bi bi-plus-circle me-1"></i>Nueva Ubicación
      </button>
    </div>

    @if (showForm()) {
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">{{ editId() ? 'Editar Ubicación' : 'Registrar Ubicación' }}</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small">Edificio *</label>
              <input class="form-control" [(ngModel)]="form.edificio" placeholder="Ej. Edificio A" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Piso *</label>
              <input class="form-control" [(ngModel)]="form.piso" placeholder="Ej. Planta baja" />
            </div>
            <div class="col-md-4">
              <label class="form-label small">Área *</label>
              <input class="form-control" [(ngModel)]="form.area" placeholder="Ej. Dirección" />
            </div>
            <div class="col-md-3">
              <label class="form-label small">Número de Aula</label>
              <input class="form-control" [(ngModel)]="form.numero_aula" />
            </div>
            <div class="col-md-3">
              <label class="form-label small">Laboratorio</label>
              <input class="form-control" [(ngModel)]="form.laboratorio" />
            </div>
            <div class="col-md-3">
              <label class="form-label small">Oficina</label>
              <input class="form-control" [(ngModel)]="form.oficina" />
            </div>
            <div class="col-md-3">
              <label class="form-label small">Almacén</label>
              <input class="form-control" [(ngModel)]="form.almacen" />
            </div>
            <div class="col-md-10">
              <label class="form-label small">Descripción</label>
              <input class="form-control" [(ngModel)]="form.descripcion" />
            </div>
            <div class="col-md-2">
              <label class="form-label small">Estado</label>
              <select class="form-select" [(ngModel)]="form.activo">
                <option [ngValue]="1">Activa</option>
                <option [ngValue]="0">Inactiva</option>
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

    <div class="card border-0 shadow-sm">
      <div class="card-body pb-2">
        <input
          class="form-control form-control-sm"
          style="max-width: 320px;"
          placeholder="Buscar por edificio, piso o área..."
          [ngModel]="filtro()"
          (ngModelChange)="filtro.set($event)"
        />
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Edificio</th>
              <th>Piso</th>
              <th>Área</th>
              <th>Detalle (Aula/Lab/Oficina/Almacén)</th>
              <th class="text-center">Artículos</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            @for (u of filtradas(); track u.id_ubicacion) {
              <tr>
                <td class="fw-semibold">{{ u.edificio }}</td>
                <td>{{ u.piso }}</td>
                <td>{{ u.area }}</td>
                <td class="small text-muted">
                  {{ formatDetalle(u) }}
                </td>
                <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis">{{ u.total_productos ?? 0 }}</span></td>
                <td class="text-center">
                  <span class="badge" [class.bg-success]="u.activo === 1" [class.bg-secondary]="u.activo !== 1">
                    {{ u.activo === 1 ? 'Activa' : 'Inactiva' }}
                  </span>
                </td>
                <td class="text-end">
                  <button class="btn btn-outline-primary btn-sm me-1" (click)="editar(u)"><i class="bi bi-pencil"></i></button>
                  <button class="btn btn-outline-danger btn-sm" (click)="eliminar(u)"><i class="bi bi-trash"></i></button>
                </td>
              </tr>
            } @empty {
              <tr><td colspan="7" class="text-center text-muted py-3">No hay ubicaciones registradas.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioUbicacionesComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioUbicacion[]>([]);
  readonly filtro = signal('');
  readonly showForm = signal(false);
  readonly editId = signal<number | null>(null);

  form = {
    edificio: '',
    piso: '',
    area: '',
    numero_aula: '',
    laboratorio: '',
    oficina: '',
    almacen: '',
    descripcion: '',
    activo: 1,
  };

  readonly filtradas = computed(() => {
    const q = this.filtro().toLowerCase().trim();
    return q
      ? this.items().filter((u) =>
          `${u.edificio} ${u.piso} ${u.area} ${u.numero_aula ?? ''} ${u.laboratorio ?? ''}`.toLowerCase().includes(q)
        )
      : this.items();
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.inv.listUbicaciones().subscribe({ next: (res) => this.items.set(res.data.items ?? []) });
  }

  nueva(): void {
    this.editId.set(null);
    this.form = {
      edificio: '',
      piso: '',
      area: '',
      numero_aula: '',
      laboratorio: '',
      oficina: '',
      almacen: '',
      descripcion: '',
      activo: 1,
    };
    this.showForm.set(true);
  }

  editar(u: InventarioUbicacion): void {
    this.editId.set(u.id_ubicacion);
    this.form = {
      edificio: u.edificio,
      piso: u.piso,
      area: u.area,
      numero_aula: u.numero_aula ?? '',
      laboratorio: u.laboratorio ?? '',
      oficina: u.oficina ?? '',
      almacen: u.almacen ?? '',
      descripcion: u.descripcion ?? '',
      activo: Number(u.activo),
    };
    this.showForm.set(true);
  }

  guardar(): void {
    if (!this.form.edificio.trim() || !this.form.piso.trim() || !this.form.area.trim()) {
      this.notify.warning('Edificio, piso y área son obligatorios.');
      return;
    }
    const id = this.editId();
    const obs = id ? this.inv.updateUbicacion(id, this.form) : this.inv.createUbicacion(this.form);
    obs.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.showForm.set(false);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al guardar ubicación.'),
    });
  }

  async eliminar(u: InventarioUbicacion): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar la ubicación "${u.edificio} - ${u.area}"?`, 'Confirmar');
    if (!ok) return;
    this.inv.deleteUbicacion(u.id_ubicacion).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'No se pudo eliminar.'),
    });
  }

  formatDetalle(u: InventarioUbicacion): string {
    return [u.numero_aula ? `Aula ${u.numero_aula}` : '', u.laboratorio, u.oficina, u.almacen].filter(Boolean).join(' · ') || '-';
  }
}
