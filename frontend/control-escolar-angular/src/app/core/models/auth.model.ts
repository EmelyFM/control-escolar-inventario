export type UserRole = 'ADMIN' | 'DOCENTE';

export interface DocenteAsignacion {
  id_asignacion: number;
  id_grupo: number;
  id_grado: number;
  numero_grado: number;
  grado_nombre: string;
  grupo_nombre: string;
  id_ciclo: number;
  ciclo_nombre: string;
}

export interface AuthUser {
  id_usuario: number;
  username: string;
  rol: UserRole;
  nombre_completo: string;
  id_docente: number | null;
  docente_nombre: string | null;
  asignacion: DocenteAsignacion | null;
}

export interface AuthTokenResponse {
  access_token: string;
  expires_in: number;
  user: AuthUser;
}
