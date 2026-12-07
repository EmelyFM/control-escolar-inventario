import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { Incidencia } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class IncidenciasService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  list(filters?: { id_ciclo?: number; modalidad?: string; estado?: string }): Observable<ApiResponse<{ items: Incidencia[] }>> {
    let params = new HttpParams();
    if (filters?.id_ciclo) params = params.set('id_ciclo', filters.id_ciclo);
    if (filters?.modalidad) params = params.set('modalidad', filters.modalidad);
    if (filters?.estado) params = params.set('estado', filters.estado);
    return this.http.get<ApiResponse<{ items: Incidencia[] }>>(`${this.apiUrl}/incidencias`, { params });
  }

  show(id: number): Observable<ApiResponse<{ item: Incidencia }>> {
    return this.http.get<ApiResponse<{ item: Incidencia }>>(`${this.apiUrl}/incidencias/${id}`);
  }

  create(body: {
    modalidad: 'ALUMNO_DOCENTE' | 'ALUMNO_ALUMNO';
    fecha: string;
    descripcion: string;
    acuerdos: string;
    compromisos: string;
    seguimiento: string;
    estado: 'ABIERTA' | 'EN_SEGUIMIENTO' | 'CERRADA';
    alumnos: number[];
    docentes: number[];
  }): Observable<ApiResponse<{ id_incidencia: number }>> {
    return this.http.post<ApiResponse<{ id_incidencia: number }>>(`${this.apiUrl}/incidencias`, body);
  }

  update(
    id: number,
    body: {
      modalidad: 'ALUMNO_DOCENTE' | 'ALUMNO_ALUMNO';
      fecha: string;
      descripcion: string;
      acuerdos: string;
      compromisos: string;
      seguimiento: string;
      estado: 'ABIERTA' | 'EN_SEGUIMIENTO' | 'CERRADA';
      alumnos: number[];
      docentes: number[];
    }
  ): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/incidencias/${id}`, body);
  }

  delete(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/incidencias/${id}`);
  }
}
