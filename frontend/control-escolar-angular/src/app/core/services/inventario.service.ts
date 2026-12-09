import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models/api-response.model';
import {
  InventarioAsignacion,
  InventarioBaja,
  InventarioCategoria,
  InventarioDashboardResumen,
  InventarioMantenimiento,
  InventarioMovimiento,
  InventarioProducto,
  InventarioResponsable,
  InventarioUbicacion,
} from '../models/inventario.model';

@Injectable({ providedIn: 'root' })
export class InventarioService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/inventario`;

  // Dashboard y Auditoría
  getDashboard(): Observable<ApiResponse<InventarioDashboardResumen>> {
    return this.http.get<ApiResponse<InventarioDashboardResumen>>(`${this.baseUrl}/dashboard`);
  }

  getAuditoria(filters?: { tabla_afectada?: string; accion?: string }): Observable<ApiResponse<{ items: any[] }>> {
    const params = this.buildParams(filters);
    return this.http.get<ApiResponse<{ items: any[] }>>(`${this.baseUrl}/auditoria`, { params });
  }

  // Categorías
  listCategorias(activos = false): Observable<ApiResponse<{ items: InventarioCategoria[] }>> {
    const params = activos ? new HttpParams().set('activos', '1') : undefined;
    return this.http.get<ApiResponse<{ items: InventarioCategoria[] }>>(`${this.baseUrl}/categorias`, { params });
  }

  createCategoria(body: Partial<InventarioCategoria>): Observable<ApiResponse<{ id_categoria: number }>> {
    return this.http.post<ApiResponse<{ id_categoria: number }>>(`${this.baseUrl}/categorias`, body);
  }

  updateCategoria(id: number, body: Partial<InventarioCategoria>): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.baseUrl}/categorias/${id}`, body);
  }

  deleteCategoria(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.baseUrl}/categorias/${id}`);
  }

  // Ubicaciones
  listUbicaciones(activos = false): Observable<ApiResponse<{ items: InventarioUbicacion[] }>> {
    const params = activos ? new HttpParams().set('activos', '1') : undefined;
    return this.http.get<ApiResponse<{ items: InventarioUbicacion[] }>>(`${this.baseUrl}/ubicaciones`, { params });
  }

  createUbicacion(body: Partial<InventarioUbicacion>): Observable<ApiResponse<{ id_ubicacion: number }>> {
    return this.http.post<ApiResponse<{ id_ubicacion: number }>>(`${this.baseUrl}/ubicaciones`, body);
  }

  updateUbicacion(id: number, body: Partial<InventarioUbicacion>): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.baseUrl}/ubicaciones/${id}`, body);
  }

  deleteUbicacion(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.baseUrl}/ubicaciones/${id}`);
  }

  // Responsables
  listResponsables(estado?: string): Observable<ApiResponse<{ items: InventarioResponsable[] }>> {
    const params = this.buildParams({ estado });
    return this.http.get<ApiResponse<{ items: InventarioResponsable[] }>>(`${this.baseUrl}/responsables`, { params });
  }

  showResponsable(id: number): Observable<ApiResponse<{ item: InventarioResponsable; productos: InventarioProducto[] }>> {
    return this.http.get<ApiResponse<{ item: InventarioResponsable; productos: InventarioProducto[] }>>(
      `${this.baseUrl}/responsables/${id}`
    );
  }

  createResponsable(body: Partial<InventarioResponsable>): Observable<ApiResponse<{ id_responsable: number }>> {
    return this.http.post<ApiResponse<{ id_responsable: number }>>(`${this.baseUrl}/responsables`, body);
  }

  updateResponsable(id: number, body: Partial<InventarioResponsable>): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.baseUrl}/responsables/${id}`, body);
  }

  deleteResponsable(id: number): Observable<ApiResponse> {
    return this.http.delete<ApiResponse>(`${this.baseUrl}/responsables/${id}`);
  }

  // Productos
  listProductos(filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ items: InventarioProducto[] }>> {
    return this.http.get<ApiResponse<{ items: InventarioProducto[] }>>(`${this.baseUrl}/productos`, {
      params: this.buildParams(filters),
    });
  }

  showProducto(id: number): Observable<ApiResponse<{ item: InventarioProducto; movimientos: InventarioMovimiento[] }>> {
    return this.http.get<ApiResponse<{ item: InventarioProducto; movimientos: InventarioMovimiento[] }>>(
      `${this.baseUrl}/productos/${id}`
    );
  }

  createProducto(formData: FormData): Observable<ApiResponse<{ id_producto: number; codigo: string }>> {
    return this.http.post<ApiResponse<{ id_producto: number; codigo: string }>>(`${this.baseUrl}/productos`, formData);
  }

  updateProducto(id: number, formData: FormData): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.baseUrl}/productos/${id}`, formData);
  }

  cambiarEstatusProducto(
    id: number,
    body: { estatus_administrativo: string; estado_fisico: string; motivo: string }
  ): Observable<ApiResponse> {
    return this.http.post<ApiResponse>(`${this.baseUrl}/productos/${id}/estatus`, body);
  }

  // Asignaciones
  listAsignaciones(filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ items: InventarioAsignacion[] }>> {
    return this.http.get<ApiResponse<{ items: InventarioAsignacion[] }>>(`${this.baseUrl}/asignaciones`, {
      params: this.buildParams(filters),
    });
  }

  createAsignacion(body: {
    id_producto: number;
    id_responsable: number;
    motivo: string;
    observaciones?: string;
  }): Observable<ApiResponse<{ id_asignacion: number }>> {
    return this.http.post<ApiResponse<{ id_asignacion: number }>>(`${this.baseUrl}/asignaciones`, body);
  }

  // Movimientos
  listMovimientos(filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ items: InventarioMovimiento[] }>> {
    return this.http.get<ApiResponse<{ items: InventarioMovimiento[] }>>(`${this.baseUrl}/movimientos`, {
      params: this.buildParams(filters),
    });
  }

  createMovimiento(body: {
    id_producto: number;
    tipo_movimiento: string;
    id_ubicacion_nueva?: number;
    id_responsable_nuevo?: number | null;
    motivo: string;
    observaciones?: string;
  }): Observable<ApiResponse<{ id_movimiento: number }>> {
    return this.http.post<ApiResponse<{ id_movimiento: number }>>(`${this.baseUrl}/movimientos`, body);
  }

  // Mantenimientos
  listMantenimientos(filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ items: InventarioMantenimiento[] }>> {
    return this.http.get<ApiResponse<{ items: InventarioMantenimiento[] }>>(`${this.baseUrl}/mantenimientos`, {
      params: this.buildParams(filters),
    });
  }

  createMantenimiento(body: Partial<InventarioMantenimiento>): Observable<ApiResponse<{ id_mantenimiento: number }>> {
    return this.http.post<ApiResponse<{ id_mantenimiento: number }>>(`${this.baseUrl}/mantenimientos`, body);
  }

  updateMantenimiento(id: number, body: Partial<InventarioMantenimiento>): Observable<ApiResponse> {
    return this.http.put<ApiResponse>(`${this.baseUrl}/mantenimientos/${id}`, body);
  }

  // Bajas
  listBajas(filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ items: InventarioBaja[] }>> {
    return this.http.get<ApiResponse<{ items: InventarioBaja[] }>>(`${this.baseUrl}/bajas`, {
      params: this.buildParams(filters),
    });
  }

  createBaja(body: {
    id_producto: number;
    motivo_baja: string;
    fecha_baja: string;
    estado_fisico: string;
    observaciones?: string;
  }): Observable<ApiResponse<{ id_baja: number }>> {
    return this.http.post<ApiResponse<{ id_baja: number }>>(`${this.baseUrl}/bajas`, body);
  }

  // Reportes
  getReporteDatos(tipo: string, filters?: Record<string, string | number | undefined>): Observable<ApiResponse<{ tipo: string; titulo: string; rows: any[] }>> {
    return this.http.get<ApiResponse<{ tipo: string; titulo: string; rows: any[] }>>(`${this.baseUrl}/reportes/datos`, {
      params: this.buildParams({ tipo, ...filters }),
    });
  }

  downloadPdf(tipo: string, filters?: Record<string, string | number | undefined>): Observable<Blob> {
    return this.http.get(`${this.baseUrl}/reportes/pdf`, {
      params: this.buildParams({ tipo, ...filters }),
      responseType: 'blob',
    });
  }

  downloadExcel(tipo: string, filters?: Record<string, string | number | undefined>): Observable<Blob> {
    return this.http.get(`${this.baseUrl}/reportes/excel`, {
      params: this.buildParams({ tipo, ...filters }),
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
