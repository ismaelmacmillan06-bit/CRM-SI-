<?php

namespace App\Services;

use App\Http\Controllers\SeguimientoController;
use App\Models\ArchivoSI;
use App\Models\Comunicado;
use App\Models\SeguimientoRecurso;
use App\Models\TareaSI;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SectionNovedadesService
{
    public const LOOKBACK_DAYS = 5;

    /**
     * Resuelve (una sola vez por petición HTTP) las novedades pendientes del apartado activo.
     * Captura los IDs nuevos antes de actualizar sic_seen_* para resaltarlos solo en esa visita.
     */
    public function resolveForCurrentRequest(?User $user = null): ?array
    {
        $req = request();
        if ($req->attributes->has('sic_section_novedades')) {
            return $req->attributes->get('sic_section_novedades');
        }

        $user = $user ?: auth()->user();
        if (!$user) {
            return $this->memoize('guest', null);
        }

        if ($req->routeIs('tablero.*')) {
            return $this->consumeTablero($user);
        }
        if ($req->routeIs('tareas.*')) {
            return $this->consumeTareas($user);
        }
        if ($req->routeIs('seguimiento.show')) {
            return $this->consumeSeguimiento($user, (string) $req->route('plataforma'));
        }
        if ($req->routeIs('herramientas.index')) {
            return $this->consumeHerramientas($user);
        }

        return $this->memoize('none', null);
    }

    public function consumeTablero(User $user): ?array
    {
        $memoKey = 'tablero';
        [$hit, $cached] = $this->getMemoized($memoKey);
        if ($hit) {
            return $cached;
        }

        $key = "sic_seen_tablero_id_{$user->id}";
        $prevId = (int) Cache::get($key, 0);
        $desde = now()->subDays(self::LOOKBACK_DAYS);

        $nuevosIds = Comunicado::visiblePara($user)
            ->activos()
            ->where('created_at', '>=', $desde)
            ->where('id', '>', $prevId)
            ->latest('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $maxId = (int) (Comunicado::visiblePara($user)->activos()->max('id') ?? 0);
        Cache::forever($key, max($prevId, $maxId));

        if (empty($nuevosIds)) {
            return $this->memoize($memoKey, null);
        }

        return $this->memoize($memoKey, [
            'section_key'    => 'tablero',
            'count'          => count($nuevosIds),
            'summary'        => null,
            'highlight_tabs' => [],
            'highlight_ids'  => ['comunicados' => $nuevosIds],
        ]);
    }

    public function consumeTareas(User $user): ?array
    {
        $memoKey = 'tareas';
        [$hit, $cached] = $this->getMemoized($memoKey);
        if ($hit) {
            return $cached;
        }

        $key = "sic_seen_tareas_id_{$user->id}";
        $prevId = (int) Cache::get($key, 0);
        $desde = now()->subDays(self::LOOKBACK_DAYS);

        $nuevasIds = TareaSI::visiblePara($user)
            ->where('created_at', '>=', $desde)
            ->where('id', '>', $prevId)
            ->latest('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $maxId = (int) (TareaSI::visiblePara($user)->max('id') ?? 0);
        Cache::forever($key, max($prevId, $maxId));

        if (empty($nuevasIds)) {
            return $this->memoize($memoKey, null);
        }

        return $this->memoize($memoKey, [
            'section_key'    => 'tareas',
            'count'          => count($nuevasIds),
            'summary'        => null,
            'highlight_tabs' => [],
            'highlight_ids'  => ['tareas' => $nuevasIds],
        ]);
    }

    public function consumeSeguimiento(User $user, string $plataforma): ?array
    {
        $memoKey = "seguimiento:{$plataforma}";
        [$hit, $cached] = $this->getMemoized($memoKey);
        if ($hit) {
            return $cached;
        }

        if (!array_key_exists($plataforma, SeguimientoController::PLATAFORMAS)) {
            return $this->memoize($memoKey, null);
        }

        $recKey = "sic_seen_seg_rec_{$plataforma}_{$user->id}";
        $prevRecId = (int) Cache::get($recKey, 0);
        $desde = now()->subDays(self::LOOKBACK_DAYS);

        $nuevosRecursos = SeguimientoRecurso::visiblePara($user)
            ->where('plataforma', $plataforma)
            ->where('created_at', '>=', $desde)
            ->where('id', '>', $prevRecId)
            ->latest('id')
            ->get(['id', 'titulo', 'categoria']);

        $maxRecId = (int) (SeguimientoRecurso::visiblePara($user)
            ->where('plataforma', $plataforma)
            ->where('created_at', '>=', $desde)
            ->max('id') ?? 0);
        Cache::forever($recKey, max($prevRecId, $maxRecId));

        if ($nuevosRecursos->isEmpty()) {
            return $this->memoize($memoKey, null);
        }

        return $this->memoize($memoKey, [
            'section_key'    => "seguimiento.{$plataforma}",
            'count'          => $nuevosRecursos->count(),
            'summary'        => null,
            'highlight_tabs' => [
                'formatos' => $nuevosRecursos->contains('categoria', 'formatos'),
                'manuales' => $nuevosRecursos->contains('categoria', 'manuales'),
            ],
            'highlight_ids' => [
                'recursos' => $nuevosRecursos->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'schools'  => [],
            ],
        ]);
    }

    public function consumeHerramientas(User $user): ?array
    {
        $memoKey = 'herramientas';
        [$hit, $cached] = $this->getMemoized($memoKey);
        if ($hit) {
            return $cached;
        }

        if (!$user->hasAnyRole(['admin', 'consultor_digital'])) {
            return $this->memoize($memoKey, null);
        }

        $recKey = "sic_seen_herramientas_id_{$user->id}";
        $prevRecId = (int) Cache::get($recKey, 0);
        $desde = now()->subDays(self::LOOKBACK_DAYS);

        $nuevosArchivos = ArchivoSI::where('created_at', '>=', $desde)
            ->where('id', '>', $prevRecId)
            ->latest('id')
            ->get(['id', 'titulo']);

        $maxRecId = (int) (ArchivoSI::where('created_at', '>=', $desde)->max('id') ?? 0);
        Cache::forever($recKey, max($prevRecId, $maxRecId));

        if ($nuevosArchivos->isEmpty()) {
            return $this->memoize($memoKey, null);
        }

        return $this->memoize($memoKey, [
            'section_key'    => 'herramientas',
            'count'          => $nuevosArchivos->count(),
            'summary'        => null,
            'highlight_tabs' => [],
            'highlight_ids'  => [
                'archivos' => $nuevosArchivos->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ],
        ]);
    }

    private function getMemoized(string $key): array
    {
        $attrs = request()->attributes;
        if ($attrs->get('sic_section_novedades_key') === $key && $attrs->has('sic_section_novedades')) {
            return [true, $attrs->get('sic_section_novedades')];
        }
        return [false, null];
    }

    private function memoize(string $key, ?array $payload): ?array
    {
        $attrs = request()->attributes;
        $attrs->set('sic_section_novedades_key', $key);
        $attrs->set('sic_section_novedades', $payload);
        return $payload;
    }
}
