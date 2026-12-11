import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { SolicitudFaltaDocente } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class SolicitudesFaltasService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  list(filters?: {
    estado?: string;
    id_docente?: number | string;
    anio?: number | string;
    fecha_inicio?: string;
    fecha_fin?: string;
  }): Observable<ApiResponse<{ items: SolicitudFaltaDocente[] }>> {
    return this.http.get<ApiResponse<{ items: SolicitudFaltaDocente[] }>>(`${this.apiUrl}/solicitudes-faltas`, {
      params: this.buildParams(filters),
    });
  }

  create(body: { fecha_falta: string; motivo?: string }): Observable<ApiResponse<{ id_solicitud: number; estado: string }>> {
    return this.http.post<ApiResponse<{ id_solicitud: number; estado: string }>>(`${this.apiUrl}/solicitudes-faltas`, body);
  }

  confirmar(id: number): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.apiUrl}/solicitudes-faltas/${id}/confirmar`, {});
  }

  rechazar(id: number, mensaje_respuesta?: string): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.apiUrl}/solicitudes-faltas/${id}/rechazar`, { mensaje_respuesta });
  }

  exportarPdf(filters?: Record<string, string | number | undefined>): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/solicitudes-faltas/exportar-pdf`, {
      params: this.buildParams(filters),
      responseType: 'blob',
    });
  }

  exportarExcel(filters?: Record<string, string | number | undefined>): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/solicitudes-faltas/exportar-excel`, {
      params: this.buildParams(filters),
      responseType: 'blob',
    });
  }

  private buildParams(filters?: Record<string, string | number | undefined | null>): HttpParams {
    let params = new HttpParams();
    if (!filters) return params;
    for (const [k, v] of Object.entries(filters)) {
      if (v !== undefined && v !== null && String(v).trim() !== '') {
        params = params.set(k, String(v));
      }
    }
    return params;
  }
}
