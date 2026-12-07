import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { Actividad, CicloEscolar, PeriodoEvaluacion } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class EvaluacionesService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  listPeriodos(idCiclo?: number, soloCicloActivo = false): Observable<ApiResponse<{ items: PeriodoEvaluacion[]; ciclo_activo: CicloEscolar | null }>> {
    let params = new HttpParams();
    if (idCiclo) params = params.set('id_ciclo', idCiclo);
    if (soloCicloActivo) params = params.set('solo_ciclo_activo', '1');
    return this.http.get<ApiResponse<{ items: PeriodoEvaluacion[]; ciclo_activo: CicloEscolar | null }>>(`${this.apiUrl}/periodos`, { params });
  }

  createPeriodo(body: {
    numero_periodo: number;
    nombre: string;
    fecha_inicio: string;
    fecha_fin: string;
    activo: number;
  }): Observable<ApiResponse<{ id_periodo: number }>> {
    return this.http.post<ApiResponse<{ id_periodo: number }>>(`${this.apiUrl}/periodos`, body);
  }

  updatePeriodo(id: number, body: { fecha_inicio: string; fecha_fin: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/periodos/${id}`, body);
  }

  deletePeriodo(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/periodos/${id}`);
  }

  listActividades(filters?: { id_materia?: number; id_periodo?: number }): Observable<ApiResponse<{ items: Actividad[] }>> {
    let params = new HttpParams();
    if (filters?.id_materia) params = params.set('id_materia', filters.id_materia);
    if (filters?.id_periodo) params = params.set('id_periodo', filters.id_periodo);
    return this.http.get<ApiResponse<{ items: Actividad[] }>>(`${this.apiUrl}/actividades`, { params });
  }

  createActividad(body: {
    id_materia: number;
    id_periodo: number;
    tipo: 'ACTIVIDAD' | 'TAREA' | 'EXAMEN';
    titulo: string;
    descripcion: string;
    ponderacion: number;
    fecha_entrega: string;
  }): Observable<ApiResponse<{ id_actividad: number }>> {
    return this.http.post<ApiResponse<{ id_actividad: number }>>(`${this.apiUrl}/actividades`, body);
  }

  updateActividad(
    id: number,
    body: {
      id_materia: number;
      id_periodo: number;
      tipo: 'ACTIVIDAD' | 'TAREA' | 'EXAMEN';
      titulo: string;
      descripcion: string;
      ponderacion: number;
      fecha_entrega: string;
    }
  ): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/actividades/${id}`, body);
  }

  deleteActividad(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/actividades/${id}`);
  }
}
