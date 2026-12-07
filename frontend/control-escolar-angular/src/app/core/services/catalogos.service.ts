import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { CicloEscolar, Grado, Grupo, Materia } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class CatalogosService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  // Grados
  getGrados(activos = false): Observable<ApiResponse<{ items: Grado[] }>> {
    const params = activos ? new HttpParams().set('activos', '1') : undefined;
    return this.http.get<ApiResponse<{ items: Grado[] }>>(`${this.apiUrl}/grados`, { params });
  }
  createGrado(body: { numero_grado: number; nombre: string; activo: number }): Observable<ApiResponse<{ id_grado: number }>> {
    return this.http.post<ApiResponse<{ id_grado: number }>>(`${this.apiUrl}/grados`, body);
  }
  updateGrado(id: number, body: { numero_grado: number; nombre: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/grados/${id}`, body);
  }
  deleteGrado(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/grados/${id}`);
  }

  // Grupos
  getGrupos(idGrado?: number, activos = false): Observable<ApiResponse<{ items: Grupo[] }>> {
    let params = new HttpParams();
    if (idGrado) params = params.set('id_grado', idGrado);
    if (activos) params = params.set('activos', '1');
    return this.http.get<ApiResponse<{ items: Grupo[] }>>(`${this.apiUrl}/grupos`, { params });
  }
  createGrupo(body: { id_grado: number; nombre: string; activo: number }): Observable<ApiResponse<{ id_grupo: number }>> {
    return this.http.post<ApiResponse<{ id_grupo: number }>>(`${this.apiUrl}/grupos`, body);
  }
  updateGrupo(id: number, body: { id_grado: number; nombre: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/grupos/${id}`, body);
  }
  deleteGrupo(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/grupos/${id}`);
  }

  // Materias
  getMaterias(idGrado?: number, activos = false): Observable<ApiResponse<{ items: Materia[] }>> {
    let params = new HttpParams();
    if (idGrado) params = params.set('id_grado', idGrado);
    if (activos) params = params.set('activos', '1');
    return this.http.get<ApiResponse<{ items: Materia[] }>>(`${this.apiUrl}/materias`, { params });
  }
  createMateria(body: { id_grado: number; clave: string; nombre: string; activo: number }): Observable<ApiResponse<{ id_materia: number }>> {
    return this.http.post<ApiResponse<{ id_materia: number }>>(`${this.apiUrl}/materias`, body);
  }
  updateMateria(id: number, body: { id_grado: number; clave: string; nombre: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/materias/${id}`, body);
  }
  deleteMateria(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/materias/${id}`);
  }

  // Ciclos Escolares
  getCiclos(): Observable<ApiResponse<{ items: CicloEscolar[] }>> {
    return this.http.get<ApiResponse<{ items: CicloEscolar[] }>>(`${this.apiUrl}/ciclos`);
  }
  createCiclo(body: { nombre: string; fecha_inicio: string; fecha_fin: string; activo: number }): Observable<ApiResponse<{ id_ciclo: number }>> {
    return this.http.post<ApiResponse<{ id_ciclo: number }>>(`${this.apiUrl}/ciclos`, body);
  }
  updateCiclo(id: number, body: { nombre: string; fecha_inicio: string; fecha_fin: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/ciclos/${id}`, body);
  }
  activarCiclo(id: number): Observable<ApiResponse<{ ciclo: CicloEscolar }>> {
    return this.http.post<ApiResponse<{ ciclo: CicloEscolar }>>(`${this.apiUrl}/ciclos/${id}/activar`, {});
  }
  deleteCiclo(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/ciclos/${id}`);
  }
}
