<?php

namespace App\Providers;

use App\Http\Controllers\SeguimientoController;
use App\Models\ArchivoSI;
use App\Models\Comunicado;
use App\Models\Process;
use App\Models\SeguimientoDefinicionAccion;
use App\Models\SeguimientoRecurso;
use App\Models\TareaSI;
use App\Services\SectionNovedadesService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Borrar datos del colegio (y editar su ficha general): admin y el consultor digital asignado.
        // Un responsable de plataforma trabaja en el colegio pero no ve estos botones.
        \Illuminate\Support\Facades\Blade::if('puedeGestionar', fn ($school) => \App\Helpers\AccesoColegios::puedeGestionar(auth()->user(), $school));
        \Illuminate\Support\Facades\Blade::if('puedeEliminar', fn ($school) => \App\Helpers\AccesoColegios::puedeEliminar(auth()->user(), $school));

        // En producción el SSL se atiende antes de Laravel: la petición llega como http
        // y los formularios salían con action="http://..." (Chrome: "información no segura").
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Excel: los textos que empiezan con "=" se guardan como texto, no como fórmula
        \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \App\Helpers\TextoSeguroValueBinder());

        // Optimización SQLite (WAL + synchronous normal) para evitar bloqueos y acelerar lecturas
        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA journal_mode=WAL;');
                DB::statement('PRAGMA synchronous=NORMAL;');
            } catch (\Throwable) {
            }
        }

        View::composer([
            'layouts.app',
            'tareas.index',
            'tablero.index',
            'tablero._card',
            'herramientas.index',
            'seguimiento.dashboard',
            'seguimiento.meta',
            'seguimiento.show',
            'seguimiento.partials._recursos_section',
            'ssa.index',
            'reporte-semanal.index',
        ], function ($view) {
            if (!auth()->check()) {
                return;
            }
            $view->with('sectionNovedades', app(SectionNovedadesService::class)->resolveForCurrentRequest());
        });

        View::composer('layouts.app', function ($view) {
            if (!auth()->check()) {
                return;
            }

            $user = auth()->user();
            $desde = now()->subDays(5);

            $hayComunicadoNuevo = false;
            $hayTareaNueva = false;
            $novedadesSeguimiento = [];
            $haySeguimientoNuevo = false;
            $hayHerramientaNueva = false;
            $conteoAccionesSeguimiento = [];
            $arranqueGlobalProcesses = collect();
            $arranqueSeguimientoCatalogo = collect();

            $sectionNovedades = null;
            try {
                // Asegura capturar novedades antes de leer las claves sic_seen_* del menú
                $sectionNovedades = app(SectionNovedadesService::class)->resolveForCurrentRequest($user);

                if (request()->routeIs('tablero.*')) {
                    $hayComunicadoNuevo = false;
                } else {
                    $lastSeenTableroId = (int) Cache::get("sic_seen_tablero_id_{$user->id}", 0);
                    $hayComunicadoNuevo = Comunicado::visiblePara($user)
                        ->activos()
                        ->where('created_at', '>=', $desde)
                        ->where('id', '>', $lastSeenTableroId)
                        ->exists();
                }

                if (request()->routeIs('tareas.*')) {
                    $hayTareaNueva = false;
                } else {
                    $lastSeenTareaId = (int) Cache::get("sic_seen_tareas_id_{$user->id}", 0);
                    $hayTareaNueva = TareaSI::visiblePara($user)
                        ->where('created_at', '>=', $desde)
                        ->where('id', '>', $lastSeenTareaId)
                        ->exists();
                }

                $latestRecByPlatform = SeguimientoRecurso::visiblePara($user)
                    ->where('created_at', '>=', $desde)
                    ->selectRaw('plataforma, MAX(id) as max_id')
                    ->groupBy('plataforma')
                    ->pluck('max_id', 'plataforma');

                $activeSegSlug = request()->routeIs('seguimiento.show')
                    ? (string) request()->route('plataforma')
                    : null;

                foreach (array_keys(SeguimientoController::PLATAFORMAS) as $segSlug) {
                    $maxSegRecId = (int) ($latestRecByPlatform[$segSlug] ?? 0);
                    $recKey = "sic_seen_seg_rec_{$segSlug}_{$user->id}";

                    $novedadesSeguimiento[$segSlug] = $activeSegSlug !== $segSlug
                        && $maxSegRecId > (int) Cache::get($recKey, 0);
                }
                $haySeguimientoNuevo = in_array(true, $novedadesSeguimiento, true);

                if ($user->hasAnyRole(['admin', 'consultor_digital'])) {
                    $maxHerrRecId = (int) (ArchivoSI::where('created_at', '>=', $desde)->max('id') ?? 0);
                    $herrRecKey = "sic_seen_herramientas_id_{$user->id}";

                    $hayHerramientaNueva = !request()->routeIs('herramientas.index')
                        && $maxHerrRecId > (int) Cache::get($herrRecKey, 0);
                }

                $rawConteosSeg = SeguimientoDefinicionAccion::selectRaw('plataforma, COUNT(*) as total')
                    ->groupBy('plataforma')
                    ->pluck('total', 'plataforma');
                foreach (array_keys(SeguimientoController::PLATAFORMAS) as $segSlug) {
                    $conteoAccionesSeguimiento[$segSlug] = (int) ($rawConteosSeg[$segSlug] ?? 0);
                }

                if ($user->hasRole('admin')) {
                    $arranqueGlobalProcesses = Process::orderBy('order')
                        ->orderBy('id')
                        ->get(['id', 'name', 'slug', 'order']);
                    $arranqueSeguimientoCatalogo = SeguimientoDefinicionAccion::orderBy('orden')
                        ->orderBy('id')
                        ->get(['id', 'plataforma', 'clave', 'etiqueta', 'orden'])
                        ->groupBy('plataforma');
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $view->with([
                'sectionNovedades'           => $sectionNovedades,
                'hayComunicadoNuevo'         => $hayComunicadoNuevo,
                'hayTareaNueva'              => $hayTareaNueva,
                'novedadesSeguimiento'       => $novedadesSeguimiento,
                'haySeguimientoNuevo'        => $haySeguimientoNuevo,
                'hayHerramientaNueva'        => $hayHerramientaNueva,
                'conteoAccionesSeguimiento'  => $conteoAccionesSeguimiento,
                'arranqueGlobalProcesses'    => $arranqueGlobalProcesses,
                'arranqueSeguimientoCatalogo'=> $arranqueSeguimientoCatalogo,
            ]);
        });
    }
}
