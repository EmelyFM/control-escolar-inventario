import { CommonModule } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { InventarioCategoria } from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-categorias',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">Categorías de Inventario</h4>
      <button class="btn btn-primary btn-sm" (click)="nueva()">
        <i class="bi bi-plus-circle me-1"></i>Nueva Categoría
      </button>
    </div>

    @if (showForm()) {
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">{{ editId() ? 'Editar Categoría' : 'Registrar Categoría' }}</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label small">Nombre *</label>
              <input class="form-control" [(ngModel)]="form.nombre" maxlength="100" />
            </div>
            <div class="col-md-5">
              <label class="form-label small">Descripción</label>
              <input class="form-control" [(ngModel)]="form.descripcion" maxlength="255" />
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
          placeholder="Buscar categoría..."
          [ngModel]="filtro()"
          (ngModelChange)="filtro.set($event)"
        />
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Nombre</th>
              <th>Descripción</th>
              <th class="text-center">Artículos</th>
              <th class="text-center">Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            @for (c of filtradas(); track c.id_categoria) {
              <tr>
                <td class="fw-semibold">{{ c.nombre }}</td>
                <td>{{ c.descripcion || '-' }}</td>
                <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis">{{ c.total_productos ?? 0 }}</span></td>
                <td class="text-center">
                  <span class="badge" [class.bg-success]="c.activo === 1" [class.bg-secondary]="c.activo !== 1">
                    {{ c.activo === 1 ? 'Activa' : 'Inactiva' }}
                  </span>
                </td>
                <td class="text-end">
                  <button class="btn btn-outline-primary btn-sm me-1" (click)="editar(c)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button class="btn btn-outline-danger btn-sm" (click)="eliminar(c)">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class InventarioCategoriasComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<InventarioCategoria[]>([]);
  readonly filtro = signal('');
  readonly showForm = signal(false);
  readonly editId = signal<number | null>(null);

  form = { nombre: '', descripcion: '', activo: 1 };

  readonly filtradas = computed(() => {
    const q = this.filtro().toLowerCase().trim();
    return q ? this.items().filter((i) => i.nombre.toLowerCase().includes(q)) : this.items();
  });

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.inv.listCategorias().subscribe({ next: (res) => this.items.set(res.data.items ?? []) });
  }

  nueva(): void {
    this.editId.set(null);
    this.form = { nombre: '', descripcion: '', activo: 1 };
    this.showForm.set(true);
  }

  editar(c: InventarioCategoria): void {
    this.editId.set(c.id_categoria);
    this.form = { nombre: c.nombre, descripcion: c.descripcion ?? '', activo: Number(c.activo) };
    this.showForm.set(true);
  }

  guardar(): void {
    if (!this.form.nombre.trim()) {
      this.notify.warning('El nombre es obligatorio.');
      return;
    }
    const id = this.editId();
    const obs = id ? this.inv.updateCategoria(id, this.form) : this.inv.createCategoria(this.form);
    obs.subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.showForm.set(false);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'Error al guardar categoría.'),
    });
  }

  async eliminar(c: InventarioCategoria): Promise<void> {
    const ok = await this.notify.confirm(`¿Eliminar la categoría "${c.nombre}"?`, 'Confirmar eliminación');
    if (!ok) return;
    this.inv.deleteCategoria(c.id_categoria).subscribe({
      next: (res) => {
        this.notify.success(res.message);
        this.load();
      },
      error: (err) => this.notify.error(err?.error?.message ?? 'No se pudo eliminar.'),
    });
  }
}
