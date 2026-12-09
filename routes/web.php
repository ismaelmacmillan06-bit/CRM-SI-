<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\FormatoEntregaController;
use App\Http\Controllers\SchoolFileController;
use App\Http\Controllers\ConsultantController;
use App\Http\Controllers\SchoolLevelProcessController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SchoolBundleController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\BundleResurtidoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\ComunicadoController;
use App\Http\Controllers\HerramientasController;
use App\Http\Controllers\SchoolServiceTypeController;
use App\Http\Controllers\SsaController;
use App\Http\Controllers\SeguimientoSicController;
use App\Http\Controllers\AlumnosDocentesController;
use App\Http\Controllers\AvanceColegiosController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\SeguimientoRecursoController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReporteSemanalController;


Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
     ->middleware(['auth', 'verified', 'verificar.acceso'])
     ->name('dashboard');

Route::get('/dashboard/acciones-arranque/excel', [DashboardController::class, 'exportAccionesArranqueExcel'])
     ->middleware(['auth', 'verified', 'verificar.acceso'])
     ->name('dashboard.acciones-arranque.excel');


Route::middleware(['auth', 'verificar.acceso'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Colegios
    Route::get('schools/plantilla',  [SchoolController::class, 'descargarPlantilla'])->name('schools.plantilla');
    Route::post('schools/importar',  [SchoolController::class, 'importarMasivo'])->name('schools.importar');
    Route::delete('schools-borrar-todo', [SchoolController::class, 'destroyAll'])->name('schools.destroy-all');
     Route::get('schools/{school}/formato-entrega/script.js', [FormatoEntregaController::class, 'script'])
          ->name('schools.formato-entrega.script');
     Route::get('schools/{school}/formato-entrega/accesos', [FormatoEntregaController::class, 'accesos'])
          ->name('schools.formato-entrega.accesos');
     Route::get('schools/{school}/formato-entrega', [FormatoEntregaController::class, 'download'])
          ->name('schools.formato-entrega');
    Route::resource('schools', SchoolController::class);

    Route::get('schools/{school}/repositorio', [SchoolFileController::class, 'index'])
        ->name('schools.repositorio.index');
    Route::post('schools/{school}/repositorio', [SchoolFileController::class, 'store'])
        ->name('schools.repositorio.store');
    Route::get('schools/{school}/repositorio/{file}/descargar', [SchoolFileController::class, 'download'])
        ->name('schools.repositorio.download');
    Route::delete('schools/{school}/repositorio/{file}', [SchoolFileController::class, 'destroy'])
        ->name('schools.repositorio.destroy');

    // Alumnos Docentes — resumen de alumnos por nivel y buscador de usuarios
    Route::get('alumnos-docentes', [AlumnosDocentesController::class, 'index'])->name('alumnos-docentes.index');
    Route::get('alumnos-docentes/buscar', [AlumnosDocentesController::class, 'buscar'])->name('alumnos-docentes.buscar');
    Route::get('alumnos-docentes/exportar', [AlumnosDocentesController::class, 'exportar'])->name('alumnos-docentes.exportar');
    Route::get('alumnos-docentes/colegio/{colegio}', [AlumnosDocentesController::class, 'colegio'])->name('alumnos-docentes.colegio');

    // Avance Colegios — cards de progreso que antes vivían en el Dashboard
    Route::get('avance-colegios', [AvanceColegiosController::class, 'index'])->name('avance-colegios.index');

    // Docentes
    Route::resource('schools.teachers', TeacherController::class)
        ->except(['show'])
        ->shallow();
    Route::post('schools/{school}/teachers/import', [TeacherController::class, 'importarMasivo'])
        ->name('schools.teachers.import');
    Route::post('schools/{school}/teachers/import-confirm', [TeacherController::class, 'confirmarImportacion'])
        ->name('schools.teachers.import-confirm');
    Route::delete('schools/{school}/teachers', [TeacherController::class, 'destroyAll'])
        ->name('schools.teachers.destroy-all');
    Route::get('teachers/template', [TeacherController::class, 'downloadTemplate'])
        ->name('teachers.template');

    // Consultores
    Route::resource('consultants', ConsultantController::class);
    Route::patch('consultants/{consultant}/password', [ConsultantController::class, 'updatePassword'])
         ->name('consultants.password');

    // Tickets
    Route::get('schools/{school}/tickets-report/excel', [TicketController::class, 'reportExcel'])
        ->name('schools.tickets.report.excel');
    Route::get('schools/{school}/tickets-report/pdf', [TicketController::class, 'reportPdf'])
        ->name('schools.tickets.report.pdf');
    Route::resource('schools.tickets', TicketController::class)
     ->shallow();    
    
    // Visitas
    Route::resource('schools.visits', VisitController::class)
     ->except(['show'])
     ->shallow();
    
    // Procesos por nivel (personalización y edición solo admin)
    Route::post('procesos-catalogo', [SchoolLevelProcessController::class, 'storeCatalogProcess'])
         ->name('processes.catalog.store');
    Route::post('procesos-catalogo/reordenar', [SchoolLevelProcessController::class, 'reorderCatalogProcesses'])
         ->name('processes.catalog.reorder');
    Route::patch('procesos-catalogo/{process}', [SchoolLevelProcessController::class, 'updateCatalogProcess'])
         ->name('processes.catalog.update');
    Route::delete('procesos-catalogo/{process}', [SchoolLevelProcessController::class, 'destroyCatalogProcess'])
         ->name('processes.catalog.destroy');

    Route::get('schools/{school}/processes', [SchoolLevelProcessController::class, 'index'])
         ->name('schools.processes.index');
    Route::post('schools/{school}/processes-masivo', [SchoolLevelProcessController::class, 'bulkUpdate'])
         ->name('schools.processes.bulk');
    Route::post('schools/{school}/processes/{schoolLevelProcess}', [SchoolLevelProcessController::class, 'update'])
         ->name('schools.processes.update');
    Route::delete('schools/{school}/processes/{schoolLevelProcess}/evidence', [SchoolLevelProcessController::class, 'destroyEvidence'])
         ->name('schools.processes.evidence.destroy');

    // Alumnos
    Route::post('schools/{school}/students/export-by-class', [StudentController::class, 'exportByClass'])
        ->name('schools.students.export-by-class');
    Route::resource('schools.students', StudentController::class)
        ->except(['show'])
         ->shallow();
    //Eliminar todos los alumnos de un colegio     
    Route::delete('schools/{school}/students/destroy-all', [StudentController::class, 'destroyAll'])
     ->name('schools.students.destroy-all');

    // Carga masiva PDF
    Route::post('schools/{school}/students/upload-pdf', [StudentController::class, 'uploadPdf'])
        ->name('schools.students.upload-pdf');
    Route::post('schools/{school}/students/import-excel', [StudentController::class, 'previsualizarImportacion'])
        ->name('schools.students.import-excel');
    Route::post('schools/{school}/students/import-confirm', [StudentController::class, 'confirmarImportacion'])
        ->name('schools.students.import-confirm');
    
    // Bundles por colegio
    Route::get('schools/{school}/bundles', [SchoolBundleController::class, 'index'])
         ->name('schools.bundles.index');
    Route::post('schools/{school}/bundles', [SchoolBundleController::class, 'store'])
         ->name('schools.bundles.store');
    Route::post('schools/{school}/bundles/import', [SchoolBundleController::class, 'importarMasivo'])
         ->name('schools.bundles.import');
    Route::delete('schools/{school}/bundles/{bundle}', [SchoolBundleController::class, 'destroy'])
         ->name('schools.bundles.destroy');
    Route::delete('schools/{school}/bundles', [SchoolBundleController::class, 'destroyAll'])
         ->name('schools.bundles.destroy-all');
    Route::post('schools/{school}/bundles/{bundle}/resurtido', [BundleResurtidoController::class, 'store'])
         ->name('schools.bundles.resurtido');
    Route::put('schools/{school}/bundles/{bundle}/resurtido/{resurtido}', [BundleResurtidoController::class, 'update'])
         ->name('schools.bundles.resurtido.update');
    Route::delete('schools/{school}/bundles/{bundle}/resurtido/{resurtido}', [BundleResurtidoController::class, 'destroy'])
         ->name('schools.bundles.resurtido.destroy');
    Route::get('api/bundles-by-series', [SchoolBundleController::class, 'getBundlesBySeries'])
        ->name('api.bundles.by.series');
     
     // Bundles catálogo
     Route::post('bundles/importar',  [BundleController::class, 'importar']) ->name('bundles.importar');
     Route::get('bundles/plantilla',  [BundleController::class, 'plantilla'])->name('bundles.plantilla');
     Route::resource('bundles', BundleController::class)->only(['index', 'create', 'store', 'destroy', 'edit', 'update']);

     // Reportes
     Route::get('reportes/zonas',      [ReporteController::class, 'reporteZonas']      )->name('reportes.zonas');
     Route::get('reportes/general',    [ReporteController::class, 'reporteGeneral']    )->name('reportes.general');
     Route::get('reportes/resurtidos', [ReporteController::class, 'reporteResurtidos'] )->name('reportes.resurtidos');
     Route::get('schools/{school}/reporte-master', [ReporteController::class, 'reporteMaster'])->name('schools.reporte-master');

     // Bitácora
     Route::get('bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');

     // Tablero SI
     Route::get('tablero',                    [ComunicadoController::class, 'index'])  ->name('tablero.index');
     Route::post('tablero',                   [ComunicadoController::class, 'store'])  ->name('tablero.store');
     Route::put('tablero/{comunicado}/audiencia', [ComunicadoController::class, 'updateAudiencia'])->name('tablero.audiencia.update');
    Route::delete('tablero/{comunicado}',    [ComunicadoController::class, 'destroy'])->name('tablero.destroy');

     // Herramientas SI
     Route::get('herramientas-si',                        [HerramientasController::class, 'index'])          ->name('herramientas.index');
     Route::get('herramientas-si/altas-bundles',          [HerramientasController::class, 'altasBundles'])   ->name('herramientas.altas-bundles');
     Route::get('herramientas-si/formato-entrega',        [HerramientasController::class, 'formatoEntrega'])->name('herramientas.formato-entrega');
     Route::get('herramientas-si/accesos',                [HerramientasController::class, 'accesos'])        ->name('herramientas.accesos');
     Route::get('herramientas-si/consulta-accesos',       [HerramientasController::class, 'consultaAccesos'])->name('herramientas.consulta-accesos');
     Route::get('herramientas-si/borrar-usuarios',        [HerramientasController::class, 'borrarUsuarios'])  ->name('herramientas.borrar-usuarios');
     Route::get('herramientas-si/cambio-usuario',         [HerramientasController::class, 'cambioUsuario'])   ->name('herramientas.cambio-usuario');
     Route::get('herramientas-si/cambio-password',        [HerramientasController::class, 'cambioPassword'])  ->name('herramientas.cambio-password');
     Route::get('herramientas-si/eliminacion-bundles',    [HerramientasController::class, 'eliminacionBundles'])->name('herramientas.eliminacion-bundles');
     Route::get('herramientas-si/reporte-accesos',        [HerramientasController::class, 'reporteAccesos'])  ->name('herramientas.reporte-accesos');
     // Script de consola del Reporte de Accesos: lo edita/elimina el admin sin tocar el repo
     Route::get('herramientas-si/reporte-accesos/script',            [HerramientasController::class, 'editarScriptReporte'])   ->name('herramientas.reporte-accesos.script');
     Route::put('herramientas-si/reporte-accesos/script',            [HerramientasController::class, 'guardarScriptReporte'])  ->name('herramientas.reporte-accesos.script.update');
     Route::delete('herramientas-si/reporte-accesos/script',         [HerramientasController::class, 'eliminarScriptReporte']) ->name('herramientas.reporte-accesos.script.destroy');
     Route::post('herramientas-si/reporte-accesos/script/restaurar', [HerramientasController::class, 'restaurarScriptReporte'])->name('herramientas.reporte-accesos.script.restore');
     Route::get('herramientas-si/vinculacion-sso',        [HerramientasController::class, 'vinculacionSso'])  ->name('herramientas.vinculacion-sso');
     Route::get('herramientas-si/template-bienvenida',    [HerramientasController::class, 'templateBienvenida'])->name('herramientas.template-bienvenida');
     Route::get('herramientas-si/template-confirmacion',  [HerramientasController::class, 'templateConfirmacion'])->name('herramientas.template-confirmacion');
     Route::post('herramientas-si/archivos',              [HerramientasController::class, 'store'])          ->name('herramientas.archivos.store');
     Route::post('herramientas-si/archivos/{archivoSI}',  [HerramientasController::class, 'update'])         ->name('herramientas.archivos.update');
     Route::delete('herramientas-si/archivos/{archivoSI}',[HerramientasController::class, 'destroy'])        ->name('herramientas.archivos.destroy');

     // Seguimiento SIC — qué le falta cargar a cada consultor digital (solo admin / consultor_digital)
     Route::get('seguimiento-sic', [SeguimientoSicController::class, 'index'])->name('seguimiento-sic.index');

     // Producción — dashboard de series por colegio a partir de un Excel (solo admin / consultor_digital)
     Route::get('produccion', [ProduccionController::class, 'index'])->name('produccion.index');
     Route::post('produccion/cargar', [ProduccionController::class, 'upload'])->name('produccion.upload');
     Route::delete('produccion', [ProduccionController::class, 'destroy'])->name('produccion.destroy');

     // Seguimiento — Catálogo editable de acciones de arranque (solo admin)
     Route::post('seguimiento/{plataforma}/catalogo-acciones', [SeguimientoController::class, 'storeCatalogAccion'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.acciones.store');
     Route::post('seguimiento/{plataforma}/catalogo-acciones/reordenar', [SeguimientoController::class, 'reorderCatalogAcciones'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.acciones.reorder');
     Route::patch('seguimiento/{plataforma}/catalogo-acciones/{accionDef}', [SeguimientoController::class, 'updateCatalogAccion'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.acciones.update');
     Route::delete('seguimiento/{plataforma}/catalogo-acciones/{accionDef}', [SeguimientoController::class, 'destroyCatalogAccion'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.acciones.destroy');

     // Seguimiento — Manuales y Formatos (antes de {plataforma}/{school} para evitar colisión de rutas)
     Route::post('seguimiento/{plataforma}/recursos', [SeguimientoRecursoController::class, 'store'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.recursos.store');
     Route::put('seguimiento/recursos/{recurso}', [SeguimientoRecursoController::class, 'update'])
          ->name('seguimiento.recursos.update');
     Route::put('seguimiento/recursos/{recurso}/audiencia', [SeguimientoRecursoController::class, 'updateAudiencia'])
          ->name('seguimiento.recursos.audiencia.update');
     Route::delete('seguimiento/recursos/{recurso}', [SeguimientoRecursoController::class, 'destroy'])
          ->name('seguimiento.recursos.destroy');
     Route::get('seguimiento/recursos/{recurso}/preview', [SeguimientoRecursoController::class, 'preview'])
          ->name('seguimiento.recursos.preview');
     Route::get('seguimiento/recursos/{recurso}/download', [SeguimientoRecursoController::class, 'download'])
          ->name('seguimiento.recursos.download');

     // Seguimiento — Meta, Global Educa, Francés y Red Roo Reads (solo admin / consultor_digital)
     Route::get('seguimiento/{plataforma}', [SeguimientoController::class, 'show'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.show');
     // Antes de {school} para que "excel" no se tome como colegio
     Route::get('seguimiento/{plataforma}/excel', [SeguimientoController::class, 'excel'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.excel');
     Route::get('seguimiento/{plataforma}/{school}', [SeguimientoController::class, 'colegio'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.colegio');
     Route::post('seguimiento/{plataforma}/{school}', [SeguimientoController::class, 'guardar'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.guardar');
     Route::post('seguimiento/{plataforma}/{school}/niveles', [SeguimientoController::class, 'guardarNiveles'])
          ->whereIn('plataforma', array_keys(SeguimientoController::PLATAFORMAS))
          ->name('seguimiento.niveles');
     // La sección vieja "Seguimiento Externo" se eliminó: sus ligas guardadas llevan al nuevo Seguimiento
     Route::redirect('seguimiento-externo/{any?}', '/seguimiento/meta')->where('any', '.*');

     // Reporte Semanal — novedades de la semana por consultor digital (solo admin / consultor_digital)
     Route::get('reporte-semanal',            [ReporteSemanalController::class, 'index'])   ->name('reporte-semanal.index');
     Route::post('reporte-semanal',           [ReporteSemanalController::class, 'store'])   ->name('reporte-semanal.store');
     Route::get('reporte-semanal/exportar',   [ReporteSemanalController::class, 'exportar'])->name('reporte-semanal.exportar');

     // Configuración — servicios contables por colegio (solo admin)
     Route::get('configuracion/servicios',                  [SchoolServiceTypeController::class, 'index'])  ->name('configuracion.servicios.index');
     Route::post('configuracion/servicios',                 [SchoolServiceTypeController::class, 'store'])  ->name('configuracion.servicios.store');
     Route::patch('configuracion/servicios/{type}/toggle',  [SchoolServiceTypeController::class, 'toggle']) ->name('configuracion.servicios.toggle');
     Route::patch('configuracion/servicios/{type}',         [SchoolServiceTypeController::class, 'update']) ->name('configuracion.servicios.update');
     Route::delete('configuracion/servicios/{type}',        [SchoolServiceTypeController::class, 'destroy'])->name('configuracion.servicios.destroy');

     // Tareas SI
     Route::get('tareas', [TareaController::class, 'index'])->name('tareas.index');
     Route::post('tareas', [TareaController::class, 'store'])->name('tareas.store');
     Route::put('tareas/{tarea}', [TareaController::class, 'update'])->name('tareas.update');
     Route::patch('tareas/{tarea}/colegios/{school}', [TareaController::class, 'updateStatus'])->name('tareas.update-status');
     Route::delete('tareas/{tarea}', [TareaController::class, 'destroy'])->name('tareas.destroy');

     // Mis Notas SI — bloc de notas personal (todos los roles, cada quien ve solo lo suyo salvo admin)
     Route::get('mis-notas',              [NoteController::class, 'index'])  ->name('notes.index');
     Route::post('mis-notas',             [NoteController::class, 'store'])  ->name('notes.store');
     Route::put('mis-notas/{note}',       [NoteController::class, 'update']) ->name('notes.update');
     Route::delete('mis-notas/{note}',    [NoteController::class, 'destroy'])->name('notes.destroy');

     // Centro de Notificaciones (todos los roles autenticados)
     Route::get('notificaciones',                          [NotificationController::class, 'index'])         ->name('notifications.index');
     Route::get('notificaciones/poll',                     [NotificationController::class, 'poll'])          ->name('notifications.poll');
     Route::post('notificaciones/leer-todas',              [NotificationController::class, 'markAllRead'])   ->name('notifications.read-all');
     Route::post('notificaciones/configuracion',           [NotificationController::class, 'updateSettings'])->name('notifications.settings');
     Route::patch('notificaciones/{notification}/leer',    [NotificationController::class, 'markRead'])   ->name('notifications.read');
     Route::delete('notificaciones/{notification}',        [NotificationController::class, 'destroy'])    ->name('notifications.destroy');
     Route::delete('notificaciones',                       [NotificationController::class, 'clear'])      ->name('notifications.clear');

     // Calendario SSA
     Route::get('ssa',                           [SsaController::class, 'index'])  ->name('ssa.index');
     Route::post('ssa',                          [SsaController::class, 'store'])  ->name('ssa.store');
     Route::patch('ssa/{ssaCapacitacion}',       [SsaController::class, 'update']) ->name('ssa.update');
     Route::delete('ssa/{ssaCapacitacion}',      [SsaController::class, 'destroy'])->name('ssa.destroy');
});






require __DIR__.'/auth.php';
