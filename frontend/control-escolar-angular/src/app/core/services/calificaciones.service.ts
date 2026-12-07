import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';

@Injectable({ providedIn: 'root' })
export class CalificacionesService {
  private readonly http = inject(HttpClient);
  private readonly apiUrl = environment.apiUrl;

  getSabana(paramsObj: {
    id_materia: number;
    id_periodo: number;
    id_grupo?: number;
    id_ciclo?: number;
  }): Observable<ApiResponse<any>> {
    let params = new HttpParams()
      .set('id_materia', paramsObj.id_materia)
      .set('id_periodo', paramsObj.id_periodo);
    if (paramsObj.id_grupo) params = params.set('id_grupo', paramsObj.id_grupo);
    if (paramsObj.id_ciclo) params = params.set('id_ciclo', paramsObj.id_ciclo);

    return this.http.get<ApiResponse<any>>(`${this.apiUrl}/calificaciones/sabana`, { params });
  }

  guardarSabana(body: {
    id_materia: number;
    id_periodo: number;
    calificaciones: Array<{ id_inscripcion: number; id_actividad: number; calificacion: number }>;
  }): Observable<ApiResponse<any>> {
    return this.http.post<ApiResponse<any>>(`${this.apiUrl}/calificaciones/guardar-sabana`, body);
  }
}
