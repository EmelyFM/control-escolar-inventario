import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { roleGuard } from './core/guards/role.guard';
import { MainLayoutComponent } from './shared/layout/main-layout.component';

export const routes: Routes = [
  {
    path: 'login',
    loadComponent: () =>
      import('./features/auth/login.component').then((m) => m.LoginComponent),
  },
  {
    path: '',
    component: MainLayoutComponent,
    canActivate: [authGuard],
    children: [
      { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
      },
      {
        path: 'grados',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/grados/grados.component').then((m) => m.GradosComponent),
      },
      {
        path: 'grupos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/grupos/grupos.component').then((m) => m.GruposComponent),
      },
      {
        path: 'materias',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/materias/materias.component').then((m) => m.MateriasComponent),
      },
      {
        path: 'ciclos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/ciclos/ciclos.component').then((m) => m.CiclosComponent),
      },
      {
        path: 'alumnos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/alumnos/alumnos.component').then((m) => m.AlumnosComponent),
      },
      {
        path: 'alumnos/mi-grupo',
        canActivate: [roleGuard(['DOCENTE'])],
        loadComponent: () =>
          import('./features/alumnos/mi-grupo.component').then((m) => m.MiGrupoComponent),
      },
      {
        path: 'docentes',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/docentes/docentes.component').then((m) => m.DocentesComponent),
      },
      {
        path: 'inscripciones',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inscripciones/inscripciones.component').then((m) => m.InscripcionesComponent),
      },
      {
        path: 'asistencias',
        loadComponent: () =>
          import('./features/asistencias/asistencias.component').then((m) => m.AsistenciasComponent),
      },
      {
        path: 'asistencias/pase-lista',
        canActivate: [roleGuard(['DOCENTE'])],
        loadComponent: () =>
          import('./features/asistencias/pase-lista.component').then((m) => m.PaseListaComponent),
      },
      {
        path: 'evaluaciones/periodos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/evaluaciones/periodos.component').then((m) => m.PeriodosComponent),
      },
      {
        path: 'evaluaciones/actividades',
        canActivate: [roleGuard(['DOCENTE'])],
        loadComponent: () =>
          import('./features/evaluaciones/actividades.component').then((m) => m.ActividadesComponent),
      },
      {
        path: 'calificaciones',
        loadComponent: () =>
          import('./features/calificaciones/calificaciones.component').then((m) => m.CalificacionesComponent),
      },
      {
        path: 'reportes/boletas',
        loadComponent: () =>
          import('./features/reportes/boletas.component').then((m) => m.BoletasComponent),
      },
      {
        path: 'reportes/estadisticas',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/reportes/estadisticas.component').then((m) => m.EstadisticasComponent),
      },
      {
        path: 'incidencias',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/incidencias/incidencias.component').then((m) => m.IncidenciasComponent),
      },
      {
        path: 'solicitudes-faltas',
        canActivate: [roleGuard(['DOCENTE'])],
        loadComponent: () =>
          import('./features/docentes/solicitudes-faltas-docente.component').then((m) => m.SolicitudesFaltasDocenteComponent),
      },
      {
        path: 'docentes/solicitudes-faltas',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/docentes/solicitudes-faltas-admin.component').then((m) => m.SolicitudesFaltasAdminComponent),
      },
      // Inventario Escolar (exclusivo ADMIN)
      {
        path: 'inventario/dashboard',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-dashboard.component').then((m) => m.InventarioDashboardComponent),
      },
      {
        path: 'inventario/productos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-productos.component').then((m) => m.InventarioProductosComponent),
      },
      {
        path: 'inventario/productos/nuevo',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-producto-form.component').then((m) => m.InventarioProductoFormComponent),
      },
      {
        path: 'inventario/productos/editar/:id',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-producto-form.component').then((m) => m.InventarioProductoFormComponent),
      },
      {
        path: 'inventario/categorias',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-categorias.component').then((m) => m.InventarioCategoriasComponent),
      },
      {
        path: 'inventario/ubicaciones',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-ubicaciones.component').then((m) => m.InventarioUbicacionesComponent),
      },
      {
        path: 'inventario/responsables',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-responsables.component').then((m) => m.InventarioResponsablesComponent),
      },
      {
        path: 'inventario/asignaciones',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-asignaciones.component').then((m) => m.InventarioAsignacionesComponent),
      },
      {
        path: 'inventario/movimientos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-movimientos.component').then((m) => m.InventarioMovimientosComponent),
      },
      {
        path: 'inventario/mantenimientos',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-mantenimientos.component').then((m) => m.InventarioMantenimientosComponent),
      },
      {
        path: 'inventario/bajas',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-bajas.component').then((m) => m.InventarioBajasComponent),
      },
      {
        path: 'inventario/reportes',
        canActivate: [roleGuard(['ADMIN'])],
        loadComponent: () =>
          import('./features/inventario/inventario-reportes.component').then((m) => m.InventarioReportesComponent),
      },
    ],
  },
  { path: '**', redirectTo: 'dashboard' },
];
