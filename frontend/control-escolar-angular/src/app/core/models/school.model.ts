export interface Grado {
  id_grado: number;
  numero_grado: number;
  nombre: string;
  activo: number;
  total_grupos?: number;
  total_materias?: number;
}

export interface Grupo {
  id_grupo: number;
  id_grado: number;
  nombre: string;
  activo: number;
  numero_grado?: number;
  grado_nombre?: string;
  total_alumnos?: number;
}

export interface Materia {
  id_materia: number;
  id_grado: number;
  clave: string;
  nombre: string;
  activo: number;
  numero_grado?: number;
  grado_nombre?: string;
}

export interface CicloEscolar {
  id_ciclo: number;
  nombre: string;
  fecha_inicio: string;
  fecha_fin: string;
  activo: number;
  total_inscripciones?: number;
}

export interface Alumno {
  id_alumno: number;
  curp: string;
  nombre: string;
  apellido_paterno: string;
  apellido_materno: string;
  nombre_completo?: string;
  nombre_ordenado?: string;
  activo: number;
  id_inscripcion?: number;
  fecha_inscripcion?: string;
  estado_inscripcion?: string;
  grado_nombre?: string;
  grupo_nombre?: string;
}

export interface Docente {
  id_docente: number;
  id_usuario: number | null;
  nombre: string;
  apellido_paterno: string;
  apellido_materno: string;
  nombre_completo?: string;
  activo: number;
  username?: string | null;
  usuario_activo?: number | null;
  id_asignacion?: number | null;
  grado_actual?: string | null;
  grupo_actual?: string | null;
}

export interface AsignacionDocente {
  id_asignacion: number;
  id_docente: number;
  id_grupo: number;
  id_ciclo: number;
  activo: number;
  docente_nombre: string;
  grupo_nombre: string;
  id_grado: number;
  numero_grado: number;
  grado_nombre: string;
  ciclo_nombre: string;
  ciclo_activo: number;
}

export interface Inscripcion {
  id_inscripcion: number;
  id_alumno: number;
  id_grupo: number;
  id_ciclo: number;
  fecha_inscripcion: string;
  estado: 'ACTIVA' | 'BAJA' | 'TRASLADO';
  curp: string;
  alumno_nombre: string;
  grupo_nombre: string;
  id_grado: number;
  numero_grado: number;
  grado_nombre: string;
  ciclo_nombre: string;
}

export interface PeriodoEvaluacion {
  id_periodo: number;
  id_ciclo: number;
  numero_periodo: number;
  nombre: string;
  fecha_inicio: string;
  fecha_fin: string;
  activo: number;
  ciclo_nombre?: string;
  ciclo_activo?: number;
  fechas_pendientes?: number;
  vigente_hoy?: number;
  total_actividades?: number;
}

export interface Actividad {
  id_actividad: number;
  id_asignacion: number;
  id_materia: number;
  id_periodo: number;
  tipo: 'ACTIVIDAD' | 'TAREA' | 'EXAMEN';
  titulo: string;
  descripcion: string | null;
  ponderacion: number;
  fecha_entrega: string;
  materia_clave?: string;
  materia_nombre?: string;
  numero_periodo?: number;
  periodo_nombre?: string;
  periodo_activo?: number;
  periodo_vigente?: number;
  total_calificaciones?: number;
}

export interface AsistenciaItem {
  id_asistencia: number;
  id_inscripcion: number;
  fecha: string;
  estado: 'ASISTENCIA' | 'FALTA' | 'RETARDO' | 'JUSTIFICADA';
  bloqueada: number;
  motivo_justificacion: string | null;
  fecha_justificacion: string | null;
  id_alumno: number;
  curp: string;
  alumno_nombre: string;
  grado_nombre: string;
  id_grupo: number;
  grupo_nombre: string;
  id_ciclo: number;
  ciclo_nombre: string;
  docente_nombre: string;
  justificada_por_nombre: string | null;
}

export interface IncidenciaParticipante {
  id_participante?: number;
  tipo_participante: 'ALUMNO' | 'DOCENTE';
  id_alumno: number | null;
  id_docente: number | null;
  curp?: string | null;
  nombre?: string;
  rol_participacion?: string;
}

export interface Incidencia {
  id_incidencia: number;
  id_ciclo: number;
  modalidad: 'ALUMNO_DOCENTE' | 'ALUMNO_ALUMNO';
  fecha: string;
  descripcion: string;
  acuerdos: string;
  compromisos: string;
  seguimiento: string | null;
  estado: 'ABIERTA' | 'EN_SEGUIMIENTO' | 'CERRADA';
  registrado_por: number;
  ciclo_nombre: string;
  registrado_por_nombre: string;
  participantes: IncidenciaParticipante[];
}

export interface SolicitudFaltaDocente {
  id_solicitud: number;
  id_docente: number;
  docente_nombre?: string;
  fecha_falta: string;
  anio: number;
  motivo: string | null;
  estado: 'PENDIENTE' | 'ACEPTADA' | 'RECHAZADA';
  mensaje_respuesta: string | null;
  confirmado_por: number | null;
  confirmado_por_nombre?: string | null;
  fecha_confirmacion: string | null;
  created_at?: string;
}
