import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { AsistenciaItem } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class AsistenciasService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  hoy(): Observable<ApiResponse<any>> {
    return this.http.get<ApiResponse<any>>(`${this.apiUrl}/asistencias/hoy`);
  }

  guardarPaseLista(body: { fecha: string; registros: Array<{ id_inscripcion: number; estado: string }> }): Observable<ApiResponse<any>> {
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/asistencias/pase-lista`, body);
  }

  list(filters?: {
    id_ciclo?: number;
    id_grupo?: number;
    fecha?: string;
    mes?: string;
    estado?: string;
  }): Observable<ApiResponse<{ items: AsistenciaItem[]; resumen: any }>> {
    let params = new HttpParams();
    if (filters?.id_ciclo) params = params.set('id_ciclo', filters.id_ciclo);
    if (filters?.id_grupo) params = params.set('id_grupo', filters.id_grupo);
    if (filters?.fecha) params = params.set('fecha', filters.fecha);
    if (filters?.mes) params = params.set('mes', filters.mes);
    if (filters?.estado) params = params.set('estado', filters.estado);
    return this.http.get<ApiResponse<{ items: AsistenciaItem[]; resumen: any }>>(`${this.apiUrl}/asistencias`, { params });
  }

  justificar(idAsistencia: number, motivo_justificacion: string): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.apiUrl}/asistencias/${idAsistencia}/justificar`, { motivo_justificacion });
  }

  exportarExcel(filters?: Record<string, any>): Observable<Blob> {
    let params = new HttpParams();
    if (filters) {
      Object.entries(filters).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') params = params.set(k, String(v));
      });
    }
    return this.http.get(`${this.apiUrl}/asistencias/exportar-excel`, { params, responseType: 'blob' });
  }

  plantillaExcel(): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/asistencias/plantilla-excel`, { responseType: 'blob' });
  }

  importarExcel(archivo: File): Observable<ApiResponse<any>> {
    const fd = new FormData();
    fd.append('archivo', archivo);
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/asistencias/importar-excel`, fd);
  }
}
