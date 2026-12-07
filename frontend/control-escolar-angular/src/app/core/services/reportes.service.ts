import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';

@Injectable({ providedIn: 'root' })
export class ReportesService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  listBoletas(filters?: { id_ciclo?: number; id_grupo?: number }): Observable<ApiResponse<{ items: any[] }>> {
    let params = new HttpParams();
    if (filters?.id_ciclo) params = params.set('id_ciclo', filters.id_ciclo);
    if (filters?.id_grupo) params = params.set('id_grupo', filters.id_grupo);
    return this.http.get<ApiResponse<{ items: any[] }>>(`${this.apiUrl}/reportes/boletas`, { params });
  }

  descargarBoletaPdf(idInscripcion: number): Observable<Blob> {
    const params = new HttpParams().set('id_inscripcion', idInscripcion);
    return this.http.get(`${this.apiUrl}/reportes/boleta-pdf`, { params, responseType: 'blob' });
  }

  getEstadisticas(filters?: {
    id_ciclo?: number;
    id_grado?: number;
    id_grupo?: number;
    id_periodo?: number;
  }): Observable<ApiResponse<any>> {
    let params = new HttpParams();
    if (filters?.id_ciclo) params = params.set('id_ciclo', filters.id_ciclo);
    if (filters?.id_grado) params = params.set('id_grado', filters.id_grado);
    if (filters?.id_grupo) params = params.set('id_grupo', filters.id_grupo);
    if (filters?.id_periodo) params = params.set('id_periodo', filters.id_periodo);
    return this.http.get<ApiResponse<any>>(`${this.apiUrl}/reportes/estadisticas`, { params });
  }
}
