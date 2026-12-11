import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { Inscripcion } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class InscripcionesService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  list(filters?: { id_ciclo?: number; id_grado?: number; id_grupo?: number }): Observable<ApiResponse<{ items: Inscripcion[] }>> {
    let params = new HttpParams();
    if (filters?.id_ciclo) params = params.set('id_ciclo', filters.id_ciclo);
    if (filters?.id_grado) params = params.set('id_grado', filters.id_grado);
    if (filters?.id_grupo) params = params.set('id_grupo', filters.id_grupo);
    return this.http.get<ApiResponse<{ items: Inscripcion[] }>>(`${this.apiUrl}/inscripciones`, { params });
  }

  create(body: {
    id_grupo: number;
    alumnos?: number[];
    id_alumno?: number;
    fecha_inscripcion: string;
    estado: 'ACTIVA' | 'BAJA' | 'TRASLADO';
  }): Observable<ApiResponse<any>> {
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/inscripciones`, body);
  }

  update(id: number, body: { id_grupo: number; fecha_inscripcion: string; estado: 'ACTIVA' | 'BAJA' | 'TRASLADO' }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/inscripciones/${id}`, body);
  }

  delete(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/inscripciones/${id}`);
  }

  candidatosPromocion(idGrupoOrigen: number): Observable<ApiResponse<any>> {
    const params = new HttpParams().set('id_grupo_origen', idGrupoOrigen);
    return this.http.get<ApiResponse<any>>(`${this.apiUrl}/inscripciones/candidatos-promocion`, { params });
  }

  promover(body: {
    accion: 'PROMOVER' | 'EGRESAR';
    alumnos: number[];
    id_grupo_destino?: number;
    id_ciclo_destino?: number;
    actualizar_si_existe?: boolean;
    fecha_inscripcion?: string;
  }): Observable<ApiResponse<any>> {
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/inscripciones/promover`, body);
  }
}
