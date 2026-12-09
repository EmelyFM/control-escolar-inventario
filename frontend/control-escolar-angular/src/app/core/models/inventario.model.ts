export type EstadoFisico = 'NUEVO' | 'BUENO' | 'REGULAR' | 'DANADO' | 'EN_REPARACION';
export type EstatusAdministrativo = 'ACTIVO' | 'INACTIVO' | 'EN_REPARACION' | 'DADO_DE_BAJA' | 'EXTRAVIADO';
export type TipoMovimiento =
  | 'ENTRADA'
  | 'SALIDA'
  | 'CAMBIO_UBICACION'
  | 'CAMBIO_RESPONSABLE'
  | 'DEVOLUCION'
  | 'TRANSFERENCIA'
  | 'CAMBIO_ESTATUS';
export type TipoMantenimiento = 'PREVENTIVO' | 'CORRECTIVO';
export type EstadoMantenimiento = 'PENDIENTE' | 'EN_PROCESO' | 'FINALIZADO' | 'CANCELADO';

export interface InventarioCategoria {
  id_categoria: number;
  nombre: string;
  descripcion: string | null;
  activo: number;
  total_productos?: number;
}

export interface InventarioUbicacion {
  id_ubicacion: number;
  edificio: string;
  piso: string;
  area: string;
  numero_aula: string | null;
  laboratorio: string | null;
  oficina: string | null;
  almacen: string | null;
  descripcion: string | null;
  activo: number;
  etiqueta_completa?: string;
  total_productos?: number;
}

export interface InventarioResponsable {
  id_responsable: number;
  nombre_completo: string;
  departamento: string;
  cargo: string;
  correo: string | null;
  telefono: string | null;
  estado: 'ACTIVO' | 'INACTIVO';
  total_productos?: number;
}

export interface InventarioProducto {
  id_producto: number;
  codigo: string;
  nombre: string;
  id_categoria: number;
  categoria_nombre?: string;
  descripcion: string | null;
  marca: string | null;
  modelo: string | null;
  numero_serie: string | null;
  fecha_adquisicion: string | null;
  costo_adquisicion: number | string;
  estado_fisico: EstadoFisico;
  estatus_administrativo: EstatusAdministrativo;
  id_ubicacion: number;
  ubicacion_nombre?: string;
  id_responsable: number | null;
  responsable_nombre?: string | null;
  responsable_cargo?: string | null;
  fotografia: string | null;
  observaciones: string | null;
  fecha_registro: string;
  registrado_por: number;
  registrado_por_nombre?: string;
}

export interface InventarioAsignacion {
  id_asignacion: number;
  id_producto: number;
  producto_codigo?: string;
  producto_nombre?: string;
  estatus_administrativo?: EstatusAdministrativo;
  id_responsable: number;
  responsable_nombre?: string;
  departamento?: string;
  cargo?: string;
  fecha_asignacion: string;
  fecha_fin: string | null;
  activa: number;
  motivo: string | null;
  observaciones: string | null;
  asignado_por_nombre?: string;
}

export interface InventarioMovimiento {
  id_movimiento: number;
  id_producto: number;
  codigo_producto: string;
  producto_nombre?: string;
  categoria_nombre?: string;
  tipo_movimiento: TipoMovimiento;
  id_ubicacion_anterior: number | null;
  ubicacion_anterior_texto: string | null;
  id_ubicacion_nueva: number | null;
  ubicacion_nueva_texto: string | null;
  id_responsable_anterior: number | null;
  responsable_anterior_texto: string | null;
  id_responsable_nuevo: number | null;
  responsable_nuevo_texto: string | null;
  estatus_anterior: string | null;
  estatus_nuevo: string | null;
  fecha_movimiento: string;
  motivo: string;
  observaciones: string | null;
  usuario_nombre?: string;
}

export interface InventarioMantenimiento {
  id_mantenimiento: number;
  id_producto: number;
  codigo_producto: string;
  producto_nombre?: string;
  estatus_administrativo?: EstatusAdministrativo;
  descripcion_dano: string;
  fecha_reporte: string;
  id_responsable: number | null;
  responsable_nombre?: string | null;
  tipo_mantenimiento: TipoMantenimiento;
  costo: number | string;
  estado_mantenimiento: EstadoMantenimiento;
  fecha_finalizacion: string | null;
  observaciones: string | null;
  registrado_por_nombre?: string;
}

export interface InventarioBaja {
  id_baja: number;
  id_producto: number;
  codigo_producto: string;
  producto_nombre?: string;
  marca?: string | null;
  modelo?: string | null;
  numero_serie?: string | null;
  categoria_nombre?: string;
  ubicacion_nombre?: string;
  motivo_baja: string;
  fecha_baja: string;
  estado_fisico: EstadoFisico;
  observaciones: string | null;
  autorizado_por_nombre?: string;
}

export interface InventarioDashboardResumen {
  totales: {
    total: number | string;
    activos: number | string;
    inactivos: number | string;
    en_reparacion: number | string;
    dados_de_baja: number | string;
    extraviados: number | string;
    valor_activo: number | string;
  };
  por_categoria: { categoria: string; total: number | string }[];
  por_ubicacion: { edificio: string; total: number | string }[];
  ultimos_movimientos: InventarioMovimiento[];
}
