import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { Alumno } from '../../core/models/school.model';
import { AlumnosService } from '../../core/services/alumnos.service';
import { AuthService } from '../../core/services/auth.service';
import { NotifyService } from '../../core/services/notify.service';
import { triggerBlobDownload } from '../../core/utils/download.util';

@Component({
  selector: 'app-mi-grupo',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h4 class="fw-bold mb-0" style="color: #1B396A;">Mi Lista de Alumnos</h4>
        @if (auth.user()?.asignacion; as asig) {
          <small class="text-muted">{{ asig.grado_nombre }} "{{ asig.grupo_nombre }}" · Ciclo {{ asig.ciclo_nombre }}</small>
        }
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-outline-success btn-sm" (click)="exportExcel()">
          <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel
        </button>
        <button class="btn btn-outline-danger btn-sm" (click)="exportPdf()">
          <i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF
        </button>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>N°</th>
              <th>CURP</th>
              <th>Nombre del Alumno</th>
              <th>Fecha Inscripción</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            @for (al of items(); track al.id_alumno; let i = $index) {
              <tr>
                <td>{{ i + 1 }}</td>
                <td class="font-monospace small">{{ al.curp }}</td>
                <td>{{ al.nombre_ordenado }}</td>
                <td>{{ al.fecha_inscripcion }}</td>
                <td><span class="badge bg-success">{{ al.estado_inscripcion }}</span></td>
              </tr>
            } @empty {
              <tr><td colspan="5" class="text-center text-muted py-4">No hay alumnos inscritos en tu grupo activo.</td></tr>
            }
          </tbody>
        </table>
      </div>
    </div>
  `,
})
export class MiGrupoComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly alumnosService = inject(AlumnosService);
  private readonly notify = inject(NotifyService);

  readonly items = signal<Alumno[]>([]);

  ngOnInit(): void {
    this.alumnosService.list().subscribe({ next: (res) => this.items.set(res.data.items) });
  }

  exportExcel(): void {
    this.alumnosService.exportarExcel().subscribe({
      next: (blob) => triggerBlobDownload(blob, 'lista_alumnos.xlsx'),
      error: (err) => this.notify.error(err.error?.message || 'Error al exportar Excel.'),
    });
  }

  exportPdf(): void {
    this.alumnosService.exportarPdf().subscribe({
      next: (blob) => triggerBlobDownload(blob, 'lista_alumnos.pdf', true),
      error: (err) => this.notify.error(err.error?.message || 'Error al exportar PDF.'),
    });
  }
}
