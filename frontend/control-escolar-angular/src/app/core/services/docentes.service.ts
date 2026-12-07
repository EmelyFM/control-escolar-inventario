import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { AsignacionDocente, Docente } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class DocentesService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  list(activos = false): Observable<ApiResponse<{ items: Docente[] }>> {
    const params = activos ? new HttpParams().set('activos', '1') : undefined;
    return this.http.get<ApiResponse<{ items: Docente[] }>>(`${this.apiUrl}/docentes`, { params });
  }

  create(body: { nombre: string; apellido_paterno: string; apellido_materno: string }): Observable<ApiResponse<{ id_docente: number }>> {
    return this.http.post<ApiResponse<{ id_docente: number }>>(`${this.apiUrl}/docentes`, body);
  }

  update(id: number, body: { nombre: string; apellido_paterno: string; apellido_materno: string; activo: number }): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/docentes/${id}`, body);
  }

  delete(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/docentes/${id}`);
  }

  crearCuenta(idDocente: number, body: { username: string; password: string }): Observable<ApiResponse<{ id_usuario: number }>> {
    return this.http.post<ApiResponse<{ id_usuario: number }>>(`${this.apiUrl}/docentes/${idDocente}/crear-cuenta`, body);
  }

  listAsignaciones(idCiclo?: number): Observable<ApiResponse<{ items: AsignacionDocente[] }>> {
    const params = idCiclo ? new HttpParams().set('id_ciclo', idCiclo) : undefined;
    return this.http.get<ApiResponse<{ items: AsignacionDocente[] }>>(`${this.apiUrl}/asignaciones`, { params });
  }

  createAsignacion(body: { id_docente: number; id_grupo: number }): Observable<ApiResponse<{ id_asignacion: number }>> {
    return this.http.post<ApiResponse<{ id_asignacion: number }>>(`${this.apiUrl}/asignaciones`, body);
  }

  desactivarAsignacion(id: number): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.apiUrl}/asignaciones/${id}/desactivar`, {});
  }

  deleteAsignacion(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/asignaciones/${id}`);
  }
}
