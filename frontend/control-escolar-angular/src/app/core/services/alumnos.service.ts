import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import { Alumno } from '../models/school.model';

@Injectable({ providedIn: 'root' })
export class AlumnosService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  list(activos = false): Observable<ApiResponse<{ items: Alumno[] }>> {
    const params = activos ? new HttpParams().set('activos', '1') : undefined;
    return this.http.get<ApiResponse<{ items: Alumno[] }>>(`${this.apiUrl}/alumnos`, { params });
  }

  create(body: {
    curp: string;
    nombre: string;
    apellido_paterno: string;
    apellido_materno: string;
    id_grupo?: number | null;
  }): Observable<ApiResponse<{ id_alumno: number }>> {
    return this.http.post<ApiResponse<{ id_alumno: number }>>(`${this.apiUrl}/alumnos`, body);
  }

  update(
    id: number,
    body: {
      curp: string;
      nombre: string;
      apellido_paterno: string;
      apellido_materno: string;
      activo: number;
    }
  ): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.apiUrl}/alumnos/${id}`, body);
  }

  delete(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.apiUrl}/alumnos/${id}`);
  }

  exportarExcel(): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/alumnos/exportar-excel`, { responseType: 'blob' });
  }

  exportarPdf(): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/alumnos/exportar-pdf`, { responseType: 'blob' });
  }

  plantillaExcel(): Observable<Blob> {
    return this.http.get(`${this.apiUrl}/alumnos/plantilla-excel`, { responseType: 'blob' });
  }

  importarExcel(archivo: File, idGrupoDefault?: number | null): Observable<ApiResponse<any>> {
    const fd = new FormData();
    fd.append('archivo', archivo);
    if (idGrupoDefault) {
      fd.append('id_grupo_default', String(idGrupoDefault));
    }
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/alumnos/importar-excel`, fd);
  }
}
