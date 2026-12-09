import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { environment } from '../../../environments/environment';
import {
  EstadoFisico,
  EstatusAdministrativo,
  InventarioCategoria,
  InventarioResponsable,
  InventarioUbicacion,
} from '../../core/models/inventario.model';
import { InventarioService } from '../../core/services/inventario.service';
import { NotifyService } from '../../core/services/notify.service';

@Component({
  selector: 'app-inventario-producto-form',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  template: `
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="fw-bold mb-0" style="color: #1B396A;">
        {{ editId() ? 'Editar Artículo ' + codigoActual() : 'Registrar Nuevo Artículo' }}
      </h4>
      <a routerLink="/inventario/productos" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al listado
      </a>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label small">Código Único</label>
            <input
              class="form-control bg-light"
              [value]="editId() ? codigoActual() : 'Automático (ESC-XXXXXX)'"
              disabled
              readonly
            />
          </div>
          <div class="col-md-5">
            <label class="form-label small">Nombre del Producto *</label>
            <input class="form-control" [(ngModel)]="form.nombre" placeholder="Ej. Laptop HP ProBook" maxlength="150" />
          </div>
          <div class="col-md-4">
            <label class="form-label small">Categoría *</label>
            <select class="form-select" [(ngModel)]="form.id_categoria">
              <option [ngValue]="0">Selecciona...</option>
              @for (c of categorias(); track c.id_categoria) {
                <option [ngValue]="c.id_categoria">{{ c.nombre }}</option>
              }
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label small">Marca</label>
            <input class="form-control" [(ngModel)]="form.marca" />
          </div>
          <div class="col-md-4">
            <label class="form-label small">Modelo</label>
            <input class="form-control" [(ngModel)]="form.modelo" />
          </div>
          <div class="col-md-4">
            <label class="form-label small">Número de Serie</label>
            <input class="form-control" [(ngModel)]="form.numero_serie" />
          </div>

          <div class="col-md-3">
            <label class="form-label small">Fecha de Adquisición</label>
            <input type="date" class="form-control" [(ngModel)]="form.fecha_adquisicion" />
          </div>
          <div class="col-md-3">
            <label class="form-label small">Costo de Adquisición (MXN)</label>
            <input type="number" min="0" step="0.01" class="form-control" [(ngModel)]="form.costo_adquisicion" />
          </div>
          <div class="col-md-3">
            <label class="form-label small">Estado Físico *</label>
            <select class="form-select" [(ngModel)]="form.estado_fisico">
              <option value="NUEVO">NUEVO</option>
              <option value="BUENO">BUENO</option>
              <option value="REGULAR">REGULAR</option>
              <option value="DANADO">DAÑADO</option>
              <option value="EN_REPARACION">EN REPARACIÓN</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small">Estatus Administrativo</label>
            <select class="form-select" [(ngModel)]="form.estatus_administrativo" [disabled]="!!editId()">
              <option value="ACTIVO">ACTIVO</option>
              <option value="INACTIVO">INACTIVO</option>
              <option value="EN_REPARACION">EN REPARACIÓN</option>
              <option value="EXTRAVIADO">EXTRAVIADO</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label small">Ubicación Física *</label>
            <select class="form-select" [(ngModel)]="form.id_ubicacion" [disabled]="!!editId()">
              <option [ngValue]="0">Selecciona ubicación...</option>
              @for (u of ubicaciones(); track u.id_ubicacion) {
                <option [ngValue]="u.id_ubicacion">{{ u.etiqueta_completa || (u.edificio + ' → ' + u.piso + ' → ' + u.area) }}</option>
              }
            </select>
            @if (editId()) {
              <small class="text-muted">Para cambiar ubicación o responsable usa el módulo de Movimientos o Asignaciones.</small>
            }
          </div>
          <div class="col-md-6">
            <label class="form-label small">Responsable de Resguardo</label>
            <select class="form-select" [(ngModel)]="form.id_responsable" [disabled]="!!editId()">
              <option [ngValue]="0">Sin asignar</option>
              @for (r of responsables(); track r.id_responsable) {
                <option [ngValue]="r.id_responsable">{{ r.nombre_completo }} ({{ r.cargo }})</option>
              }
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label small">Descripción</label>
            <textarea class="form-control" rows="2" [(ngModel)]="form.descripcion"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label small">Observaciones</label>
            <textarea class="form-control" rows="2" [(ngModel)]="form.observaciones"></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label small">Fotografía (JPG/PNG/WEBP máx 5 MB)</label>
            <input type="file" accept=".jpg,.jpeg,.png,.webp" class="form-control" (change)="onFileChange($event)" />
          </div>
          @if (previewUrl()) {
            <div class="col-md-6 d-flex align-items-center">
              <img [src]="previewUrl()" alt="Vista previa" class="img-thumbnail" style="max-height: 110px;" />
            </div>
          }
        </div>

        <div class="mt-4 d-flex gap-2">
          <button class="btn btn-primary" [disabled]="saving()" (click)="guardar()">
            <i class="bi bi-save me-1"></i>{{ saving() ? 'Guardando...' : 'Guardar Artículo' }}
          </button>
          <a routerLink="/inventario/productos" class="btn btn-outline-secondary">Cancelar</a>
        </div>
      </div>
    </div>
  `,
})
export class InventarioProductoFormComponent implements OnInit {
  private readonly inv = inject(InventarioService);
  private readonly notify = inject(NotifyService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  readonly editId = signal<number | null>(null);
  readonly codigoActual = signal('');
  readonly saving = signal(false);
  readonly previewUrl = signal<string | null>(null);

  readonly categorias = signal<InventarioCategoria[]>([]);
  readonly ubicaciones = signal<InventarioUbicacion[]>([]);
  readonly responsables = signal<InventarioResponsable[]>([]);

  selectedFile: File | null = null;

  form: {
    nombre: string;
    id_categoria: number;
    descripcion: string;
    marca: string;
    modelo: string;
    numero_serie: string;
    fecha_adquisicion: string;
    costo_adquisicion: number;
    estado_fisico: EstadoFisico;
    estatus_administrativo: EstatusAdministrativo;
    id_ubicacion: number;
    id_responsable: number;
    observaciones: string;
  } = {
    nombre: '',
    id_categoria: 0,
    descripcion: '',
    marca: '',
    modelo: '',
    numero_serie: '',
    fecha_adquisicion: '',
    costo_adquisicion: 0,
    estado_fisico: 'BUENO',
    estatus_administrativo: 'ACTIVO',
    id_ubicacion: 0,
    id_responsable: 0,
    observaciones: '',
  };

  ngOnInit(): void {
    this.inv.listCategorias(true).subscribe({ next: (r) => this.categorias.set(r.data.items ?? []) });
    this.inv.listUbicaciones(true).subscribe({ next: (r) => this.ubicaciones.set(r.data.items ?? []) });
    this.inv.listResponsables('ACTIVO').subscribe({ next: (r) => this.responsables.set(r.data.items ?? []) });

    const idParam = Number(this.route.snapshot.paramMap.get('id') ?? 0);
    if (idParam > 0) {
      this.editId.set(idParam);
      this.inv.showProducto(idParam).subscribe({
        next: (res) => {
          const p = res.data.item;
          this.codigoActual.set(p.codigo);
          this.form = {
            nombre: p.nombre,
            id_categoria: Number(p.id_categoria),
            descripcion: p.descripcion ?? '',
            marca: p.marca ?? '',
            modelo: p.modelo ?? '',
            numero_serie: p.numero_serie ?? '',
            fecha_adquisicion: p.fecha_adquisicion ?? '',
            costo_adquisicion: Number(p.costo_adquisicion ?? 0),
            estado_fisico: p.estado_fisico,
            estatus_administrativo: p.estatus_administrativo,
            id_ubicacion: Number(p.id_ubicacion),
            id_responsable: Number(p.id_responsable ?? 0),
            observaciones: p.observaciones ?? '',
          };
          if (p.fotografia) {
            const baseOrigin = environment.apiUrl.replace(/\/api\/v1$/, '');
            this.previewUrl.set(`${baseOrigin}/${p.fotografia}`);
          }
        },
        error: () => this.router.navigate(['/inventario/productos']),
      });
    }
  }

  onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    this.selectedFile = file;
    if (file) {
      const reader = new FileReader();
      reader.onload = () => this.previewUrl.set(String(reader.result));
      reader.readAsDataURL(file);
    }
  }

  guardar(): void {
    if (!this.form.nombre.trim() || this.form.id_categoria <= 0 || this.form.id_ubicacion <= 0) {
      this.notify.warning('Nombre, categoría y ubicación son obligatorios.');
      return;
    }

    const fd = new FormData();
    fd.append('nombre', this.form.nombre.trim());
    fd.append('id_categoria', String(this.form.id_categoria));
    fd.append('descripcion', this.form.descripcion);
    fd.append('marca', this.form.marca);
    fd.append('modelo', this.form.modelo);
    fd.append('numero_serie', this.form.numero_serie);
    fd.append('fecha_adquisicion', this.form.fecha_adquisicion);
    fd.append('costo_adquisicion', String(this.form.costo_adquisicion ?? 0));
    fd.append('estado_fisico', this.form.estado_fisico);
    fd.append('estatus_administrativo', this.form.estatus_administrativo);
    fd.append('id_ubicacion', String(this.form.id_ubicacion));
    if (this.form.id_responsable > 0) {
      fd.append('id_responsable', String(this.form.id_responsable));
    }
    fd.append('observaciones', this.form.observaciones);
    if (this.selectedFile) {
      fd.append('fotografia_archivo', this.selectedFile);
    }

    this.saving.set(true);
    const id = this.editId();
    const obs = id ? this.inv.updateProducto(id, fd) : this.inv.createProducto(fd);

    obs.subscribe({
      next: (res) => {
        this.saving.set(false);
        this.notify.success(res.message);
        this.router.navigate(['/inventario/productos']);
      },
      error: (err) => {
        this.saving.set(false);
        this.notify.error(err?.error?.message ?? 'Error al guardar el artículo.');
      },
    });
  }
}
