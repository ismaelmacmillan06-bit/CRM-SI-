@php
    $notifInitUnread   = (int) ($notifUnreadCount ?? 0);
    $notifInitLatest   = (int) ($notifLatestId ?? 0);
    $notifInitSummary  = $notifCategorySummary ?? [];
    $notifInitItems    = $notifInitialItems ?? [];
    $notifSystemUsers  = $notifSystemUsers ?? [];
    $notifShowLogin    = (bool) ($mostrarResumenLoginNotif ?? false);
    $notifPrevSeenId   = $notifPrevSeenId ?? null;
    $notifIsAdmin      = auth()->user()?->hasRole('admin') ?? false;
    $notifCategories   = \App\Models\UserNotification::CATEGORIAS;
    $notifRoleLabels   = \App\Models\UserNotification::ROL_ETIQUETAS;

    $allUnreadCollection = collect($notifInitItems)->where('is_unread', true)->values();
    $newSinceLastCollection = $notifPrevSeenId !== null
        ? $allUnreadCollection->filter(fn ($i) => (int) $i['id'] > (int) $notifPrevSeenId)->values()
        : $allUnreadCollection;

    $hasNewSinceLast = $newSinceLastCollection->isNotEmpty();
    $loginDisplayItems = ($hasNewSinceLast ? $newSinceLastCollection : $allUnreadCollection)->take(12)->values()->all();
    $loginAllUnreadPreview = $allUnreadCollection->take(12)->values()->all();
    $loginNewCount = $newSinceLastCollection->count();
    $loginTotalUnreadCount = $allUnreadCollection->count();

    $loginCatSummary = [];
    $summarySource = $hasNewSinceLast ? $newSinceLastCollection : $allUnreadCollection;
    if ($summarySource->isNotEmpty()) {
        $grouped = $summarySource->groupBy('category');
        foreach ($notifCategories as $slug => $meta) {
            $cnt = isset($grouped[$slug]) ? $grouped[$slug]->count() : 0;
            if ($cnt > 0) {
                $loginCatSummary[] = [
                    'slug'  => $slug,
                    'label' => $meta['label'],
                    'icon'  => $meta['icon'],
                    'count' => $cnt,
                ];
            }
        }
    }
@endphp

{{-- Estilos y JS en archivos aparte: el navegador los guarda y no se descargan en cada página --}}
<link rel="stylesheet" href="{{ asset('css/notificaciones.css') }}?v={{ filemtime(public_path('css/notificaciones.css')) }}">

{{-- Stack de banners flotantes en tiempo real (una notificación nueva) --}}
<div id="sic-toast-stack" class="sic-toast-stack" aria-live="polite"></div>

{{-- Banner flotante de resumen al iniciar sesión --}}
@if($notifShowLogin && $loginTotalUnreadCount > 0)
<div class="sic-login-summary" id="sic-login-summary" role="region" aria-label="Resumen de notificaciones nuevas">
    <div class="sic-login-summary-head">
        <div style="min-width:0; flex:1">
            <div class="sic-login-summary-title">
                <span>👋 ¡Hola, {{ auth()->user()->name }}!</span>
                <span class="sic-bell-badge" id="sic-login-badge">
                    {{ $hasNewSinceLast ? $loginNewCount . ($loginNewCount === 1 ? ' nueva' : ' nuevas') : $loginTotalUnreadCount . ($loginTotalUnreadCount === 1 ? ' pendiente' : ' pendientes') }}
                </span>
            </div>
            <div class="sic-login-summary-sub" id="sic-login-sub">
                @if($hasNewSinceLast)
                    Mientras no estabas recibiste {{ $loginNewCount }} {{ $loginNewCount === 1 ? 'notificación nueva' : 'notificaciones nuevas' }}.
                @else
                    Tienes {{ $loginTotalUnreadCount }} {{ $loginTotalUnreadCount === 1 ? 'notificación sin leer' : 'notificaciones sin leer' }} de sesiones anteriores.
                @endif
            </div>
            @if($hasNewSinceLast && $loginTotalUnreadCount > $loginNewCount)
            <div class="sic-login-mode-tabs">
                <button type="button" class="sic-login-mode-btn active" id="sic-login-tab-new" onclick="SicNotif.setLoginSummaryMode('new')">
                    Nuevas ({{ $loginNewCount }})
                </button>
                <button type="button" class="sic-login-mode-btn" id="sic-login-tab-all" onclick="SicNotif.setLoginSummaryMode('all')">
                    Todas sin leer ({{ $loginTotalUnreadCount }})
                </button>
            </div>
            @endif
        </div>
        <button type="button" class="sic-hdr-close" onclick="SicNotif.dismissLoginSummary()" aria-label="Cerrar resumen">✕</button>
    </div>

    <div class="sic-login-summary-body">
        @if(count($loginCatSummary) > 0)
        <div class="sic-login-summary-pills">
            @foreach($loginCatSummary as $catSum)
                <button type="button" class="sic-summary-pill" onclick="SicNotif.dismissLoginSummary(); SicNotif.openModal({ category: '{{ $catSum['slug'] }}', status: 'unread' })">
                    <span>{{ $catSum['icon'] }}</span>
                    <span>{{ $catSum['count'] }} {{ $catSum['label'] }}</span>
                </button>
            @endforeach
        </div>
        @endif

        <div class="sic-login-summary-list" id="sic-login-summary-list">
            @foreach($loginDisplayItems as $item)
                <button type="button" class="sic-login-summary-item" onclick="SicNotif.dismissLoginSummary(); SicNotif.openModal({ selectId: {{ $item['id'] }} })">
                    <span style="font-size:14px; line-height:1.2; flex-shrink:0">{{ $item['icon'] }}</span>
                    <div style="min-width:0; flex:1">
                        <div class="sic-login-summary-item-title">{{ $item['title'] }}</div>
                        <div class="sic-login-summary-item-meta">
                            {{ $item['category_label'] }}@if(!empty($item['school_name'])) • {{ $item['school_name'] }}@endif • {{ $item['created_human'] }}
                        </div>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    <div class="sic-login-summary-footer">
        <button type="button" class="btn btn-primary btn-sm" onclick="SicNotif.dismissLoginSummary(); SicNotif.openModal()">
            🔔 Ver todas en el panel
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="SicNotif.markAllRead().then(() => SicNotif.dismissLoginSummary())">
            ✓ Marcar todas leídas
        </button>
    </div>
    <div class="sic-login-progress"><div class="sic-login-progress-bar"></div></div>
</div>
@endif

{{-- Panel Flotante Compacto de Notificaciones --}}
<div id="sic-notif-modal" class="sic-notif-backdrop" role="dialog" aria-modal="true" aria-labelledby="sic-notif-modal-title">
    <div class="sic-notif-modal" onclick="event.stopPropagation()">
        <div class="sic-notif-header">
            <div class="sic-notif-header-left">
                <div class="sic-notif-header-title" id="sic-notif-modal-title">
                    <span>🔔 Notificaciones</span>
                    <span class="sic-bell-badge" id="sic-modal-unread-pill">{{ $notifInitUnread }}</span>
                </div>
            </div>
            <div class="sic-notif-header-actions">
                <button type="button" id="sic-win-notif-btn" class="sic-hdr-icon-btn is-icon-only" style="display:none" onclick="SicNotif.requestWindowsPermission()" title="Activar avisos en Windows">
                    <span id="sic-win-notif-label">🖥️</span>
                </button>
                <button type="button" id="sic-silent-toggle-btn" class="sic-hdr-icon-btn" onclick="SicNotif.toggleSilentMode()" title="Silenciar avisos y banners (seguirán llegando sin molestar)">
                    <span class="sic-hdr-btn-ico">🔕</span>
                    <span class="sic-hdr-btn-txt" id="sic-silent-toggle-label">Silenciar</span>
                </button>
                <button type="button" id="sic-settings-open-btn" class="sic-hdr-icon-btn" onclick="SicNotif.openSettingsModal()" title="Configurar notificaciones">
                    <span class="sic-hdr-btn-ico">⚙️</span>
                    <span class="sic-hdr-btn-txt">Configurar</span>
                </button>
                <button type="button" class="sic-hdr-close" onclick="SicNotif.closeModal()" aria-label="Cerrar notificaciones">✕</button>
            </div>
        </div>

        {{-- Barra compacta: solo "Todas" visible + botón desplegable de filtros --}}
        <div class="sic-controls-bar">
            <div class="sic-cat-dropdown-wrap" id="sic-cat-dropdown-wrap">
                <button type="button" class="sic-cat-dropdown-btn" id="sic-cat-dropdown-btn" onclick="SicNotif.toggleCategoryMenu()">
                    <span id="sic-cat-active-label">📋 Todas</span>
                    <span class="sic-cat-active-count" id="sic-cat-active-count">{{ $notifInitUnread }}</span>
                    <span style="font-size:10px;opacity:.85">▾</span>
                </button>
                <div class="sic-cat-dropdown-menu" id="sic-cat-dropdown-menu">
                    <button type="button" class="sic-cat-option active" data-category="all" onclick="SicNotif.setCategory('all')">
                        <span>📋 Todas</span>
                        <span class="sic-cat-opt-count" id="sic-tab-count-all">{{ $notifInitUnread }}</span>
                    </button>
                    @foreach($notifCategories as $slug => $meta)
                        <button type="button" class="sic-cat-option" data-category="{{ $slug }}" onclick="SicNotif.setCategory('{{ $slug }}')">
                            <span>{{ $meta['icon'] }} {{ $meta['label'] }}</span>
                            <span class="sic-cat-opt-count" id="sic-tab-count-{{ $slug }}">0</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="sic-controls-right">
                <button type="button" id="sic-toggle-filters-btn" class="sic-dropdown-toggle-btn" onclick="SicNotif.toggleFilters()">
                    <span>🔍 Filtros</span>
                    <span style="font-size:10px">▾</span>
                </button>
                <button type="button" class="sic-link-btn" onclick="SicNotif.markAllRead()" title="Marcar todas como leídas">✓ Leer</button>
            </div>
        </div>

        {{-- Panel desplegable de filtros con selectores propios del CRM --}}
        <div class="sic-notif-toolbar" id="sic-notif-toolbar">
            <div class="sic-toolbar-row">
                <input type="text" id="sic-filter-search" class="sic-filter-input" placeholder="{{ $notifIsAdmin ? '🔍 Buscar colegio, persona o título...' : '🔍 Buscar colegio o título...' }}" oninput="SicNotif.onSearchInput()">
            </div>
            <div class="sic-toolbar-row">
                <div class="sic-cselect" id="sic-csel-status">
                    <button type="button" class="sic-cselect-btn" onclick="SicNotif.toggleCustomSelect('status')">
                        <span class="sic-cselect-label" id="sic-csel-label-status">Estado: Todas</span>
                        <span class="sic-cselect-arrow">▾</span>
                    </button>
                    <div class="sic-cselect-menu" id="sic-csel-menu-status"></div>
                </div>
                <div class="sic-cselect" id="sic-csel-priority">
                    <button type="button" class="sic-cselect-btn" onclick="SicNotif.toggleCustomSelect('priority')">
                        <span class="sic-cselect-label" id="sic-csel-label-priority">Prioridad: Todas</span>
                        <span class="sic-cselect-arrow">▾</span>
                    </button>
                    <div class="sic-cselect-menu align-right" id="sic-csel-menu-priority"></div>
                </div>
            </div>
            <div class="sic-toolbar-row">
                <div class="sic-cselect" id="sic-csel-school">
                    <button type="button" class="sic-cselect-btn" onclick="SicNotif.toggleCustomSelect('school')">
                        <span class="sic-cselect-label" id="sic-csel-label-school">Colegios: Todos</span>
                        <span class="sic-cselect-arrow">▾</span>
                    </button>
                    <div class="sic-cselect-menu" id="sic-csel-menu-school"></div>
                </div>
            </div>
            @if($notifIsAdmin)
            <div class="sic-toolbar-row">
                <div class="sic-cselect" id="sic-csel-role">
                    <button type="button" class="sic-cselect-btn" onclick="SicNotif.toggleCustomSelect('role')">
                        <span class="sic-cselect-label" id="sic-csel-label-role">Rol: Todos</span>
                        <span class="sic-cselect-arrow">▾</span>
                    </button>
                    <div class="sic-cselect-menu" id="sic-csel-menu-role"></div>
                </div>
                <div class="sic-cselect" id="sic-csel-actor">
                    <button type="button" class="sic-cselect-btn" onclick="SicNotif.toggleCustomSelect('actor')">
                        <span class="sic-cselect-label" id="sic-csel-label-actor">Persona: Todas</span>
                        <span class="sic-cselect-arrow">▾</span>
                    </button>
                    <div class="sic-cselect-menu align-right" id="sic-csel-menu-actor"></div>
                </div>
            </div>
            @endif
            <div class="sic-toolbar-row">
                <div class="sic-seg-btns" title="Organizar notificaciones">
                    <button type="button" class="sic-seg-btn active" data-group="date" onclick="SicNotif.setGrouping('date')">📅 Fecha</button>
                    <button type="button" class="sic-seg-btn" data-group="category" onclick="SicNotif.setGrouping('category')">🗂️ Área</button>
                    <button type="button" class="sic-seg-btn" data-group="school" onclick="SicNotif.setGrouping('school')">🏫 Colegio</button>
                    @if($notifIsAdmin)
                    <button type="button" class="sic-seg-btn" data-group="actor" onclick="SicNotif.setGrouping('actor')">👤 Persona</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Cuerpo compacto: Lista de 1 columna / Simulación de detalle por módulo --}}
        <div class="sic-notif-body" id="sic-notif-body">
            <div class="sic-notif-list-pane" id="sic-notif-list-pane"></div>
            <div class="sic-notif-detail-pane" id="sic-notif-detail-pane"></div>
        </div>

        <div class="sic-notif-footer">
            <span id="sic-notif-footer-count">Al día</span>
            <div style="display:flex;align-items:center;gap:8px">
                <button type="button" class="sic-link-btn" onclick="SicNotif.clearNotifications('read')" title="Borrar leídas">🧹 Limpiar leídas</button>
                <button type="button" class="sic-link-btn" style="color:#dc2626" onclick="SicNotif.clearNotifications('all')">🗑️ Vaciar</button>
            </div>
        </div>
    </div>
</div>

@php
    $sicNotifSettings = $notifPrefs ?? (auth()->user()?->notificationPrefs() ?? \App\Models\User::defaultNotificationPrefs());
    $sicNotifCats = \App\Models\UserNotification::CATEGORIAS;
    $sicIsSilentInit = !empty($sicNotifSettings['silent_mode']) || ($sicNotifSettings['show_floating_banner'] ?? true) === false;
@endphp

<div id="sic-notif-settings-modal" class="sic-settings-backdrop" role="dialog" aria-modal="true" aria-labelledby="sic-settings-title" onclick="if (event.target === this) SicNotif.closeSettingsModal()">
    <div class="sic-settings-modal">
        <div class="sic-settings-header">
            <div>
                <h2 id="sic-settings-title" class="sic-settings-title">⚙️ Configuración de notificaciones SIC</h2>
                <p class="sic-settings-subtitle">
                    Elige si deseas ver avisos y banners o trabajar en modo silencioso, y decide exactamente qué novedades recibir.
                </p>
            </div>
            <button type="button" class="sic-hdr-close" onclick="SicNotif.closeSettingsModal()" aria-label="Cerrar ajustes">✕</button>
        </div>

        <div class="sic-settings-body">
            <div class="sic-settings-section">
                <div class="sic-settings-sec-top">
                    <h3 class="sic-settings-section-title">Modo de avisos y banners</h3>
                </div>

                <div class="sic-mode-grid">
                    <button type="button" id="sic-mode-card-active"
                            class="sic-mode-card {{ !$sicIsSilentInit ? 'is-selected' : '' }}"
                            onclick="SicNotif.setNotificationMode(false)">
                        <span class="sic-mode-icon">🔔</span>
                        <div class="sic-mode-info">
                            <div class="sic-mode-head">
                                <strong>Avisos activos (con banners)</strong>
                                <span class="sic-mode-badge">Activo</span>
                            </div>
                            <span>Muestra tarjetas flotantes en pantalla al llegar novedades y habilita el resumen y avisos de Windows.</span>
                        </div>
                    </button>

                    <button type="button" id="sic-mode-card-silent"
                            class="sic-mode-card {{ $sicIsSilentInit ? 'is-selected' : '' }}"
                            onclick="SicNotif.setNotificationMode(true)">
                        <span class="sic-mode-icon">🔕</span>
                        <div class="sic-mode-info">
                            <div class="sic-mode-head">
                                <strong>Modo silencioso (sin banners)</strong>
                                <span class="sic-mode-badge">Activo</span>
                            </div>
                            <span>Las notificaciones llegan en silencio solo a tu bandeja. No salen banners, resumen al entrar ni avisos de Windows.</span>
                        </div>
                    </button>
                </div>

                <div id="sic-silent-pause-note" class="sic-silent-pause-note {{ $sicIsSilentInit ? 'is-visible' : '' }}">
                    🔕 Con el <strong>Modo silencioso</strong> activado, los banners, el resumen al entrar y las alertas de Windows quedan pausados automáticamente.
                </div>

                <div id="sic-delivery-subsettings" class="sic-delivery-subsettings {{ $sicIsSilentInit ? 'is-muted' : '' }}">
                    <div class="sic-setting-row">
                        <div class="sic-setting-info">
                            <strong>⏱️ Duración de cada banner</strong>
                            <span>Segundos que permanece visible cada tarjeta antes de pasar a la siguiente.</span>
                        </div>
                        <select id="sic-set-duration" class="sic-setting-select">
                            @foreach([5, 8, 12, 15] as $sec)
                                <option value="{{ $sec }}" {{ (int) ($sicNotifSettings['banner_duration_sec'] ?? 8) === $sec ? 'selected' : '' }}>{{ $sec }} segundos</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sic-setting-row">
                        <div class="sic-setting-info">
                            <strong>👋 Resumen al iniciar sesión</strong>
                            <span>Muestra un resumen automático de pendientes al entrar al CRM.</span>
                        </div>
                        <label class="sic-switch">
                            <input type="checkbox" id="sic-set-login" {{ !empty($sicNotifSettings['show_login_summary']) ? 'checked' : '' }}>
                            <span class="sic-switch-slider"></span>
                        </label>
                    </div>

                    <div class="sic-setting-row">
                        <div class="sic-setting-info">
                            <strong>🖥️ Notificaciones de escritorio en Windows</strong>
                            <span>Muestra alertas del sistema aunque tengas Chrome minimizado o en otra pestaña.</span>
                        </div>
                        <label class="sic-switch">
                            <input type="checkbox" id="sic-set-windows" {{ !empty($sicNotifSettings['windows_desktop']) ? 'checked' : '' }}>
                            <span class="sic-switch-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="sic-settings-rows">
                    <div class="sic-setting-row">
                        <div class="sic-setting-info">
                            <strong>🚨 Solo guardar prioridad Alta o Urgente</strong>
                            <span>Filtra avisos de prioridad Baja o Normal para mantener tu bandeja enfocada en lo crítico.</span>
                        </div>
                        <label class="sic-switch">
                            <input type="checkbox" id="sic-set-priority" {{ !empty($sicNotifSettings['only_high_priority']) ? 'checked' : '' }}>
                            <span class="sic-switch-slider"></span>
                        </label>
                    </div>

                    <div class="sic-setting-row">
                        <div class="sic-setting-info">
                            <strong>🗜️ Modo compacto</strong>
                            <span>Reduce el tamaño del panel, las tarjetas y los banners flotantes para que sean más discretos manteniendo lectura clara y los botones Detalles e Ir.</span>
                        </div>
                        <label class="sic-switch">
                            <input type="checkbox" id="sic-set-compact" {{ !empty($sicNotifSettings['compact_mode']) ? 'checked' : '' }}>
                            <span class="sic-switch-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="sic-settings-section">
                <div class="sic-settings-sec-top">
                    <h3 class="sic-settings-section-title">Temas que me interesa recibir</h3>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="sic-mini-chip-btn" onclick="SicNotif.setAllCategories(true)">Activar todos</button>
                        <button type="button" class="sic-mini-chip-btn" onclick="SicNotif.setAllCategories(false)">Desactivar todos</button>
                    </div>
                </div>
                <div class="sic-cats-grid">
                    @foreach($sicNotifCats as $catSlug => $catMeta)
                        <div class="sic-cat-card">
                            <div class="sic-cat-card-title">
                                <span class="sic-cat-pill-ico" style="background:{{ $catMeta['bg'] }}; color:{{ $catMeta['color'] }};">{{ $catMeta['icon'] }}</span>
                                <span>{{ $catMeta['label'] }}</span>
                            </div>
                            <label class="sic-switch">
                                <input type="checkbox" class="sic-set-cat" data-category="{{ $catSlug }}"
                                    {{ ($sicNotifSettings['categories'][$catSlug] ?? true) ? 'checked' : '' }}>
                                <span class="sic-switch-slider"></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="sic-settings-footer">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span id="sic-settings-status" style="font-size:12.5px; font-weight:600; color:#047857;"></span>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <button type="button" class="sic-settings-btn-ghost" onclick="SicNotif.closeSettingsModal()">Cancelar</button>
                <button type="button" id="sic-settings-save-btn" class="sic-settings-btn-primary" onclick="SicNotif.saveSettings()">💾 Guardar ajustes</button>
            </div>
        </div>
    </div>
</div>

<script>
window.SicNotifConfig = {
    routes: {
        index:     @json(route('notifications.index')),
        poll:      @json(route('notifications.poll')),
        readAll:   @json(route('notifications.read-all')),
        clear:     @json(route('notifications.clear')),
        settings:  @json(route('notifications.settings')),
        dashboard: @json(route('dashboard')),
        base:      @json(url('/notificaciones')),
    },
    winLogoUrl: @json(asset('icons/logo-sic.png') . '?v=3'),
    initialPrefs: @json($sicNotifSettings),
    isAdmin: @json($notifIsAdmin),
    systemUsers: @json($notifSystemUsers),
    roleLabels: @json($notifRoleLabels),
    loginNewItems: @json($newSinceLastCollection->take(12)->values()->all()),
    loginAllUnreadItems: @json($loginAllUnreadPreview),
    categories: @json(collect($notifCategories)->map(fn ($m) => ['icon' => $m['icon'], 'label' => $m['label']])),
    unreadCount: {{ $notifInitUnread }},
    latestId: {{ $notifInitLatest }},
    allItems: @json($notifInitItems),
    loadedFromServer: {{ count($notifInitItems) > 0 ? 'true' : 'false' }},
    showLogin: @json((bool) $notifShowLogin),
    loginWindows: @json($notifShowLogin && $loginTotalUnreadCount > 0 ? [
        'title' => $hasNewSinceLast
            ? "MacmillanSI CRM — Recibiste {$loginNewCount} notificación(es) nueva(s)"
            : "MacmillanSI CRM — Tienes {$loginTotalUnreadCount} notificación(es) pendiente(s)",
        'body' => collect($loginCatSummary)->map(fn ($c) => "{$c['icon']} {$c['count']} {$c['label']}")->implode(' • '),
    ] : null),
};
</script>
<script src="{{ asset('js/notificaciones.js') }}?v={{ filemtime(public_path('js/notificaciones.js')) }}"></script>
