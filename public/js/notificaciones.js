/* Centro de notificaciones de SICentral.
   Los datos del usuario llegan en window.SicNotifConfig (partials/notifications-center.blade.php). */
(function () {
const CFG = window.SicNotifConfig || {};
window.SicNotif = (function () {
    const routes = {
        index:     CFG.routes.index,
        poll:      CFG.routes.poll,
        readAll:   CFG.routes.readAll,
        clear:     CFG.routes.clear,
        settings:  CFG.routes.settings,
        dashboard: CFG.routes.dashboard,
        readOne:   (id) => CFG.routes.base + '/' + id + '/leer',
        delOne:    (id) => CFG.routes.base + '/' + id,
    };
    const winLogoUrl = CFG.winLogoUrl;
    const initialPrefs = CFG.initialPrefs;

    const isAdmin = CFG.isAdmin;
    const systemUsers = CFG.systemUsers;
    const roleLabels = CFG.roleLabels;
    const loginNewItems = CFG.loginNewItems;
    const loginAllUnreadItems = CFG.loginAllUnreadItems;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const CATEGORY_META = {
        all: { icon: '📋', label: 'Todas' },
        ...CFG.categories,
    };

    const SHOWN_KEY = 'sic_shown_banner_ids';
    function loadShownBannerIds() {
        try {
            const raw = JSON.parse(sessionStorage.getItem(SHOWN_KEY) || '[]');
            return new Set(Array.isArray(raw) ? raw.map(Number) : []);
        } catch (e) {
            return new Set();
        }
    }
    function persistShownBannerIds(set) {
        try {
            sessionStorage.setItem(SHOWN_KEY, JSON.stringify(Array.from(set).slice(-120)));
        } catch (e) {}
    }

    const shownBannerIds = loadShownBannerIds();

    const state = {
        prefs: Object.assign({
            silent_mode: false,
            compact_mode: false,
            show_floating_banner: true,
            banner_duration_sec: 8,
            show_login_summary: true,
            windows_desktop: true,
            only_high_priority: false,
            categories: {},
        }, initialPrefs || {}),
        unreadCount: CFG.unreadCount,
        latestId: CFG.latestId,
        category: 'all',
        status: 'all',
        priority: 'all',
        schoolId: 'all',
        actorRole: 'all',
        actorName: 'all',
        search: '',
        grouping: 'date',
        allItems: CFG.allItems,
        items: [],
        selectedId: null,
        isOpen: false,
        catMenuOpen: false,
        filtersOpen: false,
        openSelectKey: null,
        collapsedGroups: {},
        loadedFromServer: CFG.loadedFromServer,
        pollingInFlight: false,
    };

    if (state.prefs?.compact_mode && document.body) {
        document.body.classList.add('sic-notif-compact');
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function api(url, method = 'GET', body = null) {
        const opts = {
            method,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        };
        if (body !== null) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    }

    function updateBell(unreadCount) {
        state.unreadCount = Number(unreadCount || 0);
        const btn   = document.getElementById('sic-notif-bell-btn');
        const badge = document.getElementById('sic-notif-bell-badge');
        const pill  = document.getElementById('sic-modal-unread-pill');

        if (badge) {
            badge.textContent = state.unreadCount > 99 ? '99+' : String(state.unreadCount);
            badge.classList.toggle('is-zero', state.unreadCount === 0);
        }
        if (btn) {
            btn.classList.toggle('has-unread', state.unreadCount > 0);
        }
        if (pill) {
            pill.textContent = state.unreadCount > 99 ? '99+' : String(state.unreadCount);
            pill.classList.toggle('is-zero', state.unreadCount === 0);
        }
    }

    function syncActiveCategoryButton(unreadByCat, totalUnread) {
        const meta = CATEGORY_META[state.category] || CATEGORY_META.all;
        const lbl = document.getElementById('sic-cat-active-label');
        const cnt = document.getElementById('sic-cat-active-count');
        if (lbl) lbl.textContent = `${meta.icon} ${meta.label}`;
        if (cnt) {
            const val = state.category === 'all' ? totalUnread : (unreadByCat[state.category] || 0);
            cnt.textContent = String(val);
            cnt.style.display = val > 0 ? 'inline-flex' : 'none';
        }
    }

    // ── SELECTORES PERSONALIZADOS CRM + CASCADA ROL -> PERSONA ──
    function renderCustomSelect(key, currentVal, defaultLabel, options) {
        const wrap = document.getElementById(`sic-csel-${key}`);
        const menu = document.getElementById(`sic-csel-menu-${key}`);
        const lbl  = document.getElementById(`sic-csel-label-${key}`);
        const btn  = wrap?.querySelector('.sic-cselect-btn');
        if (!wrap || !menu || !lbl || !btn) return;

        const selectedOpt = options.find(o => String(o.value) === String(currentVal));
        lbl.textContent = selectedOpt && String(currentVal) !== 'all' ? selectedOpt.selectedText : defaultLabel;
        btn.classList.toggle('has-filter', String(currentVal) !== 'all');

        menu.innerHTML = options.map(opt => {
            const isActive = String(opt.value) === String(currentVal);
            return `
                <button type="button"
                        class="sic-cselect-option ${isActive ? 'active' : ''}"
                        data-csel-key="${escapeHtml(key)}"
                        data-csel-val="${escapeHtml(opt.value)}"
                        onclick="SicNotif.selectFilterOption(this.dataset.cselKey, this.dataset.cselVal)">
                    <span class="sic-cselect-opt-text">${escapeHtml(opt.label)}</span>
                    ${opt.badge !== undefined && opt.badge !== null ? `<span class="sic-cselect-opt-badge">${escapeHtml(opt.badge)}</span>` : ''}
                </button>`;
        }).join('');
    }

    function toggleCustomSelect(key) {
        closeCategoryMenu();
        const next = state.openSelectKey === key ? null : key;
        closeAllCustomSelects();
        if (next) {
            state.openSelectKey = next;
            document.getElementById(`sic-csel-${next}`)?.classList.add('is-open');
        }
    }

    function closeAllCustomSelects() {
        state.openSelectKey = null;
        document.querySelectorAll('.sic-cselect.is-open').forEach(el => el.classList.remove('is-open'));
    }

    function selectFilterOption(key, value) {
        closeAllCustomSelects();
        if (key === 'status') state.status = value;
        if (key === 'priority') state.priority = value;
        if (key === 'school') state.schoolId = value;
        if (key === 'role') {
            state.actorRole = value;
            // Si la persona elegida no pertenece al rol seleccionado, restablecer al instante
            if (value !== 'all' && state.actorName !== 'all') {
                const validActors = getFilteredActorsForRole(value).map(a => a.name);
                if (!validActors.includes(state.actorName)) {
                    state.actorName = 'all';
                }
            }
        }
        if (key === 'actor') state.actorName = value;

        closeDetailView();
        computeAndApplyLocalCounts();
        applyLocalFilters();
    }

    function getFilteredActorsForRole(roleSlug) {
        const countsByActor = new Map();
        state.allItems.forEach((item) => {
            const name = item.actor_name || 'Sistema SIC';
            const role = item.actor_role || 'sistema';
            if (!countsByActor.has(name)) {
                countsByActor.set(name, {
                    name,
                    role,
                    roleLabel: item.actor_role_label || 'Sistema',
                    total: 0,
                    unread: 0,
                });
            }
            const entry = countsByActor.get(name);
            entry.total++;
            if (item.is_unread) entry.unread++;
        });

        // Combinar con usuarios del sistema para que al filtrar por Rol aparezcan todas las personas de ese rol
        if (Array.isArray(systemUsers)) {
            systemUsers.forEach((u) => {
                if (!countsByActor.has(u.name)) {
                    countsByActor.set(u.name, {
                        name: u.name,
                        role: u.role || 'sistema',
                        roleLabel: u.role_label || '',
                        total: 0,
                        unread: 0,
                    });
                }
            });
        }

        let list = Array.from(countsByActor.values());
        if (roleSlug && roleSlug !== 'all') {
            list = list.filter(a => a.role === roleSlug);
        }
        return list.sort((a, b) => (b.unread - a.unread) || (b.total - a.total) || a.name.localeCompare(b.name));
    }

    function computeAndApplyLocalCounts() {
        const unreadByCat = {};
        const schoolMap = new Map();
        let totalUnread = 0;

        state.allItems.forEach((item) => {
            if (item.is_unread) {
                totalUnread++;
                unreadByCat[item.category] = (unreadByCat[item.category] || 0) + 1;
            }
            if (item.school_id && item.school_name) {
                if (!schoolMap.has(item.school_id)) {
                    schoolMap.set(item.school_id, { id: item.school_id, name: item.school_name, total: 0, unread: 0 });
                }
                const entry = schoolMap.get(item.school_id);
                entry.total++;
                if (item.is_unread) entry.unread++;
            }
        });

        updateBell(totalUnread);

        document.querySelectorAll('#sic-cat-dropdown-menu .sic-cat-option').forEach((btn) => {
            const cat = btn.dataset.category;
            const el = document.getElementById(`sic-tab-count-${cat}`);
            if (!el) return;
            const val = cat === 'all' ? totalUnread : (unreadByCat[cat] || 0);
            el.textContent = String(val);
            el.style.display = val > 0 ? 'inline-flex' : 'none';
        });

        syncActiveCategoryButton(unreadByCat, totalUnread);

        // Renderizar selectores personalizados del CRM
        renderCustomSelect('status', state.status, 'Estado: Todas', [
            { value: 'all',    label: 'Todas (leídas y nuevas)', selectedText: 'Estado: Todas',   badge: state.allItems.length },
            { value: 'unread', label: 'Solo sin leer',           selectedText: 'Solo sin leer',   badge: totalUnread },
            { value: 'read',   label: 'Solo leídas',             selectedText: 'Solo leídas',     badge: Math.max(0, state.allItems.length - totalUnread) },
        ]);

        const impCount = state.allItems.filter(i => ['high', 'urgent'].includes(i.priority)).length;
        renderCustomSelect('priority', state.priority, 'Prioridad: Todas', [
            { value: 'all',       label: 'Cualquier prioridad', selectedText: 'Prioridad: Todas', badge: state.allItems.length },
            { value: 'important', label: 'Alta / Urgente',      selectedText: 'Alta / Urgente',   badge: impCount },
        ]);

        const schools = Array.from(schoolMap.values()).sort((a, b) => (b.unread - a.unread) || a.name.localeCompare(b.name));
        renderCustomSelect('school', state.schoolId, 'Colegios: Todos', [
            { value: 'all', label: 'Todos los colegios', selectedText: 'Colegios: Todos', badge: schools.length },
            ...schools.map(s => ({
                value: String(s.id),
                label: s.name,
                selectedText: s.name,
                badge: s.unread > 0 ? `${s.unread} nuevas` : s.total,
            })),
        ]);

        if (isAdmin) {
            const roleCountMap = {};
            state.allItems.forEach((i) => {
                const r = i.actor_role || 'sistema';
                roleCountMap[r] = (roleCountMap[r] || 0) + 1;
            });

            const roleOptions = [
                { value: 'all', label: 'Todos los roles', selectedText: 'Rol: Todos', badge: state.allItems.length },
                ...Object.entries(roleLabels).map(([slug, label]) => ({
                    value: slug,
                    label: label,
                    selectedText: label,
                    badge: roleCountMap[slug] || 0,
                })),
                { value: 'sistema', label: 'Sistema (recordatorios)', selectedText: 'Sistema', badge: roleCountMap['sistema'] || 0 },
            ];
            renderCustomSelect('role', state.actorRole, 'Rol: Todos', roleOptions);

            const actors = getFilteredActorsForRole(state.actorRole);
            renderCustomSelect('actor', state.actorName, 'Persona: Todas', [
                { value: 'all', label: 'Todas las personas', selectedText: 'Persona: Todas', badge: actors.length },
                ...actors.map(a => ({
                    value: a.name,
                    label: state.actorRole === 'all' && a.roleLabel ? `${a.name} · ${a.roleLabel}` : a.name,
                    selectedText: a.name,
                    badge: a.unread > 0 ? `${a.unread} nuevas` : a.total,
                })),
            ]);
        }
    }

    function applyLocalFilters() {
        const term = state.search.trim().toLowerCase();
        state.items = state.allItems.filter((item) => {
            if (state.category !== 'all' && item.category !== state.category) return false;
            if (state.status === 'unread' && !item.is_unread) return false;
            if (state.status === 'read' && item.is_unread) return false;
            if (state.priority === 'important' && !['high', 'urgent'].includes(item.priority)) return false;
            if (state.schoolId !== 'all' && String(item.school_id) !== String(state.schoolId)) return false;
            if (isAdmin && state.actorRole !== 'all' && (item.actor_role || 'sistema') !== state.actorRole) return false;
            if (isAdmin && state.actorName !== 'all' && (item.actor_name || '') !== state.actorName) return false;
            if (term !== '') {
                const hay = [item.title, item.message, item.school_name, item.actor_name, item.actor_role_label].join(' ').toLowerCase();
                if (!hay.includes(term)) return false;
            }
            return true;
        });

        const footerLbl = document.getElementById('sic-notif-footer-count');
        if (footerLbl) {
            footerLbl.textContent = state.items.length === 1
                ? '1 notificación en esta vista'
                : `${state.items.length} notificaciones en esta vista`;
        }

        renderList();
        if (state.selectedId && state.items.some(i => i.id === state.selectedId)) {
            renderDetail();
        } else if (state.selectedId) {
            closeDetailView();
        }
    }

    function updateCategoryCounts(counts) {
        if (!counts) return;
        let totalUnread = 0;
        const unreadByCat = {};
        Object.keys(counts).forEach((slug) => {
            const c = counts[slug];
            const u = Number(c.unread || 0);
            unreadByCat[slug] = u;
            totalUnread += u;
            const el = document.getElementById(`sic-tab-count-${slug}`);
            if (el) {
                el.textContent = String(u);
                el.style.display = u > 0 ? 'inline-flex' : 'none';
            }
        });
        const allEl = document.getElementById('sic-tab-count-all');
        if (allEl) {
            allEl.textContent = String(totalUnread);
            allEl.style.display = totalUnread > 0 ? 'inline-flex' : 'none';
        }
        syncActiveCategoryButton(unreadByCat, totalUnread);
    }

    async function syncAllFromServer(openDetailId = null) {
        try {
            const data = await api(`${routes.index}?limit=100`);
            state.allItems = data.notifications || [];
            state.loadedFromServer = true;
            if (data.latest_id) state.latestId = Math.max(state.latestId, Number(data.latest_id));
            computeAndApplyLocalCounts();
            applyLocalFilters();

            if (openDetailId && state.allItems.some(i => i.id === openDetailId)) {
                await selectNotification(openDetailId, true);
            }
        } catch (e) {}
    }

    function groupItems(items) {
        const groups = new Map();
        items.forEach((item) => {
            let key = item.date_group || 'Recientes';
            let label = key;
            if (state.grouping === 'category') {
                key = item.category;
                label = `${item.category_icon} ${item.category_label}`;
            } else if (state.grouping === 'school') {
                key = item.school_id ? `school_${item.school_id}` : 'general';
                label = item.school_name ? `🏫 ${item.school_name}` : '🌐 Generales';
            } else if (state.grouping === 'actor') {
                key = `actor_${item.actor_name || 'sistema'}`;
                const roleTxt = item.actor_role_label ? ` (${item.actor_role_label})` : '';
                label = `👤 ${item.actor_name || 'Sistema SIC'}${roleTxt}`;
            }
            if (!groups.has(key)) groups.set(key, { key, label, items: [] });
            groups.get(key).items.push(item);
        });
        return Array.from(groups.values());
    }

    function renderList() {
        const pane = document.getElementById('sic-notif-list-pane');
        if (!pane) return;

        if (!state.items.length) {
            pane.innerHTML = `
                <div style="text-align:center; padding:38px 16px; color:var(--text-muted)">
                    <div style="font-size:32px; margin-bottom:8px">✨</div>
                    <div style="font-family:'Bricolage Grotesque',sans-serif; font-size:14.5px; font-weight:600; color:var(--text); margin-bottom:3px">
                        Todo al día
                    </div>
                    <div style="font-size:12px">No hay notificaciones para este filtro.</div>
                </div>`;
            return;
        }

        const isCompact = Boolean(state.prefs && state.prefs.compact_mode);
        const groups = groupItems(state.items);
        pane.innerHTML = groups.map(group => {
            const collapsed = !!state.collapsedGroups[group.key];
            const unreadInGroup = group.items.filter(i => i.is_unread).length;
            const cardsHtml = collapsed ? '' : group.items.map(item => {
                const unreadClass = item.is_unread ? 'is-unread' : '';
                if (isCompact) {
                    const metaParts = [];
                    if (item.priority === 'urgent') metaParts.push('🔴 Urgente');
                    if (item.school_name) metaParts.push(item.school_name);
                    metaParts.push(item.created_human);

                    return `
                        <div class="sic-notif-card is-compact-row ${unreadClass}" onclick="SicNotif.selectNotification(${item.id}, true)">
                            <span class="sic-compact-ico" style="background:${item.category_bg};color:${item.category_color}" title="${escapeHtml(item.category_label)}">
                                ${item.icon}
                                ${item.is_unread ? '<span class="sic-unread-dot" title="Sin leer"></span>' : ''}
                            </span>
                            <div class="sic-compact-main">
                                <div class="sic-card-title" title="${escapeHtml(item.title)}">${escapeHtml(item.title)}</div>
                                <div class="sic-compact-sub">
                                    <span class="sic-compact-sub-text">${escapeHtml(metaParts.join(' • '))}</span>
                                </div>
                            </div>
                            <div class="sic-card-actions" onclick="event.stopPropagation()">
                                <button type="button" class="sic-mini-btn primary" onclick="SicNotif.selectNotification(${item.id}, true)">Detalles</button>
                                ${item.action_url ? `<button type="button" class="sic-mini-btn" onclick="SicNotif.goToAction(${item.id})">Ir ↗</button>` : ''}
                            </div>
                        </div>`;
                }

                const prioBadge = (item.priority === 'urgent' || item.priority === 'high')
                    ? `<span class="sic-chip" style="background:${item.priority_bg};color:${item.priority_color}">${escapeHtml(item.priority_label)}</span>`
                    : '';
                const schoolChip = item.school_name
                    ? `<span class="sic-chip" style="background:#f3f4f6;color:#374151" title="${escapeHtml(item.school_name)}">🏫 ${escapeHtml(item.school_name)}</span>`
                    : '';
                const actorLine = isAdmin && item.actor_role_label
                    ? `Por ${item.actor_name} (${item.actor_role_label})`
                    : `Por ${item.actor_name}`;

                return `
                    <div class="sic-notif-card ${unreadClass}" onclick="SicNotif.selectNotification(${item.id}, true)">
                        <div class="sic-card-top">
                            <div class="sic-card-badges">
                                ${item.is_unread ? '<span class="sic-unread-dot" title="Sin leer"></span>' : ''}
                                <span class="sic-chip" style="background:${item.category_bg};color:${item.category_color}">
                                    ${item.icon} ${escapeHtml(item.category_label)}
                                </span>
                                ${prioBadge}
                                ${schoolChip}
                            </div>
                            <span class="sic-card-time" title="${escapeHtml(item.created_exact)}">${escapeHtml(item.created_human)}</span>
                        </div>
                        <div class="sic-card-title">${escapeHtml(item.title)}</div>
                        <div class="sic-card-msg">${escapeHtml(item.message)}</div>
                        <div class="sic-card-footer">
                            <span class="sic-card-actor">${escapeHtml(actorLine)}</span>
                            <div class="sic-card-actions" onclick="event.stopPropagation()">
                                <button type="button" class="sic-mini-btn primary" onclick="SicNotif.selectNotification(${item.id}, true)">Detalles</button>
                                ${item.action_url ? `<button type="button" class="sic-mini-btn" onclick="SicNotif.goToAction(${item.id})">Ir ↗</button>` : ''}
                                <button type="button" class="sic-mini-btn" onclick="SicNotif.toggleRead(${item.id})" title="${item.is_unread ? 'Marcar leída' : 'Marcar no leída'}">
                                    ${item.is_unread ? '✓' : '↺'}
                                </button>
                                <button type="button" class="sic-mini-btn danger" onclick="SicNotif.removeOne(${item.id})" title="Eliminar">🗑️</button>
                            </div>
                        </div>
                    </div>`;
            }).join('');

            return `
                <div class="sic-group-block">
                    <div class="sic-group-header" data-group-key="${escapeHtml(group.key)}" onclick="SicNotif.toggleGroup(this.dataset.groupKey)">
                        <div class="sic-group-header-left">
                            <span>${collapsed ? '▸' : '▾'}</span>
                            <span>${escapeHtml(group.label)}</span>
                            <span class="sic-group-count">${group.items.length}${unreadInGroup > 0 ? ` • ${unreadInGroup} nuevas` : ''}</span>
                        </div>
                    </div>
                    ${cardsHtml}
                </div>`;
        }).join('');
    }

    // ── RENDERIZADORES DE SIMULACIÓN POR MÓDULO ──
    function renderTareaSimulation(item) {
        const d = item.details || {};
        const titulo = d['Título'] || d['Tarea'] || item.title;
        const aud = d['Audiencia'] || 'Equipo SI';

        return `
            <div class="sic-sim-card">
                <div class="sic-sim-header">
                    <div>
                        <div class="sic-sim-title">✅ ${escapeHtml(titulo)}</div>
                        <div style="margin-top:5px">
                            <span style="display:inline-block;font-size:10.5px;font-weight:600;padding:2px 8px;border-radius:999px;color:#4f46e5;background:#eef2ff">
                                👥 ${escapeHtml(aud)}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="sic-sim-body">
                    <div class="sic-sim-meta-grid">
                        <div>
                            <div class="sic-sim-meta-label">Colegios asignados</div>
                            <div class="sic-sim-meta-value">${escapeHtml(d['Colegios incluidos'] || '—')} colegio(s)</div>
                        </div>
                        <div>
                            <div class="sic-sim-meta-label">Publicado por</div>
                            <div class="sic-sim-meta-value">${escapeHtml(item.actor_name)}</div>
                        </div>
                    </div>
                    <div>
                        <div class="sic-sim-section-lbl">Instrucciones de la tarea</div>
                        <div class="sic-sim-desc">${escapeHtml(d['Descripción'] || item.message)}</div>
                    </div>
                </div>
            </div>`;
    }

    function renderTableroSimulation(item) {
        const d = item.details || {};
        const titulo = d['Título'] || item.title;
        const vigencia = d['Vigencia'] || 'Sin fecha límite';
        const tieneArchivo = d['Adjunto'] && d['Adjunto'] !== 'Sin archivo adjunto';
        const tieneEnlace = d['Enlace'] && d['Enlace'] !== 'Sin enlace externo';

        return `
            <div class="sic-sim-card">
                <div class="sic-sim-header">
                    <div>
                        <div class="sic-sim-title">📌 ${escapeHtml(titulo)}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:3px">Tablero SI • Para: <strong>${escapeHtml(d['Audiencia'] || 'Equipo')}</strong></div>
                    </div>
                    <span class="badge ${vigencia === 'Sin fecha límite' ? 'badge-success' : 'badge-warning'}">
                        ${vigencia === 'Sin fecha límite' ? '✓ Vigente' : '⏳ ' + escapeHtml(vigencia)}
                    </span>
                </div>
                <div class="sic-sim-body">
                    <div class="sic-sim-desc">${escapeHtml(d['Contenido'] || item.message)}</div>
                    ${tieneArchivo ? `
                        <div class="sic-sim-file-box">
                            <div class="sic-sim-file-ext" style="background:#fef2f2;color:#dc2626">📎</div>
                            <div style="min-width:0">
                                <div class="sic-sim-meta-label">Archivo adjunto</div>
                                <div class="sic-sim-meta-value">${escapeHtml(d['Adjunto'])}</div>
                            </div>
                        </div>` : ''}
                    ${tieneEnlace ? `
                        <div style="padding:8px 10px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;font-size:12px;color:#1d4ed8;word-break:break-all">
                            🔗 ${escapeHtml(d['Enlace'])}
                        </div>` : ''}
                    <div style="font-size:11px;color:var(--text-muted);display:flex;justify-content:space-between;padding-top:6px;border-top:1px solid var(--border)">
                        <span>Publicado por ${escapeHtml(item.actor_name)}</span>
                        <span>${escapeHtml(item.created_exact)}</span>
                    </div>
                </div>
            </div>`;
    }

    function renderManualesSimulation(item) {
        const d = item.details || {};
        const archivo = d['Archivo'] || '';
        const upper = archivo.toUpperCase();
        const ext = upper.includes('XLS') ? ['XLSX', '#15803d', '#f0fdf4']
            : (upper.includes('DOC') ? ['DOCX', '#1d4ed8', '#eff6ff']
            : (upper.includes('PPT') ? ['PPTX', '#c2410c', '#fff7ed']
            : ['PDF', '#dc2626', '#fef2f2']));

        return `
            <div class="sic-sim-card">
                <div class="sic-sim-header">
                    <div>
                        <div class="sic-sim-title">📚 ${escapeHtml(d['Recurso'] || item.title)}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
                            Seguimiento → <strong>${escapeHtml(d['Plataforma'] || 'Plataforma')}</strong> • ${escapeHtml(d['Tipo'] || 'Recurso')}
                        </div>
                    </div>
                </div>
                <div class="sic-sim-body">
                    <div class="sic-sim-file-box">
                        <div class="sic-sim-file-ext" style="background:${ext[2]};color:${ext[1]};border:1px solid ${ext[1]}33">${ext[0]}</div>
                        <div style="min-width:0;flex:1">
                            <div class="sic-sim-meta-value">${escapeHtml(archivo || 'Documento disponible')}</div>
                            <div style="font-size:11px;color:var(--text-muted);margin-top:2px">Audiencia: ${escapeHtml(d['Audiencia'] || 'General')}</div>
                        </div>
                    </div>
                    <div>
                        <div class="sic-sim-section-lbl">Descripción</div>
                        <div class="sic-sim-desc">${escapeHtml(d['Descripción'] || item.message)}</div>
                    </div>
                </div>
            </div>`;
    }

    function renderGeneralSimulation(item) {
        const d = item.details || {};
        const entries = Object.entries(d);
        const esProxima = item.event_type === 'capacitacion_proxima';
        const subHeader = esProxima ? 'Recordatorio de Capacitación / Sesión' : item.category_label;

        return `
            <div class="sic-sim-card">
                <div class="sic-sim-header">
                    <div>
                        <div class="sic-sim-title">${item.icon} ${escapeHtml(item.title)}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
                            ${escapeHtml(subHeader)}${item.school_name ? ' • 🏫 ' + escapeHtml(item.school_name) : ''}
                        </div>
                    </div>
                    ${esProxima ? '<span class="badge badge-danger">⏰ Próxima</span>' : ''}
                </div>
                <div class="sic-sim-body">
                    <div class="sic-sim-desc">${escapeHtml(item.message)}</div>
                    ${entries.length ? `
                        <div class="sic-sim-meta-grid">
                            ${entries.map(([k, v]) => `
                                <div>
                                    <div class="sic-sim-meta-label">${escapeHtml(k)}</div>
                                    <div class="sic-sim-meta-value">${escapeHtml(Array.isArray(v) ? v.join(', ') : v)}</div>
                                </div>`).join('')}
                        </div>` : ''}
                    <div style="font-size:11px;color:var(--text-muted);display:flex;justify-content:space-between">
                        <span>Por ${escapeHtml(item.actor_name)}</span>
                        <span>${escapeHtml(item.created_exact)}</span>
                    </div>
                </div>
            </div>`;
    }

    function renderDetail() {
        const pane = document.getElementById('sic-notif-detail-pane');
        if (!pane) return;

        const item = state.items.find(i => i.id === state.selectedId) || state.allItems.find(i => i.id === state.selectedId);
        if (!item) {
            closeDetailView();
            return;
        }

        let simHtml = '';
        if (item.category === 'tareas') {
            simHtml = renderTareaSimulation(item);
        } else if (item.category === 'tablero') {
            simHtml = renderTableroSimulation(item);
        } else if (item.category === 'manuales') {
            simHtml = renderManualesSimulation(item);
        } else {
            simHtml = renderGeneralSimulation(item);
        }

        pane.innerHTML = `
            <div class="sic-detail-nav">
                <button type="button" class="sic-mini-btn" onclick="SicNotif.closeDetailView()">← Volver a la lista</button>
                <span class="sic-chip" style="background:${item.is_unread ? '#fee2e2' : '#d1fae5'};color:${item.is_unread ? '#991b1b' : '#065f46'}">
                    ${item.is_unread ? '● Sin leer' : '✓ Leída'}
                </span>
            </div>
            ${simHtml}
            <div class="sic-detail-footer">
                ${item.action_url ? `
                    <button type="button" class="btn btn-primary btn-sm" onclick="SicNotif.goToAction(${item.id})">
                        ${escapeHtml(item.action_label || 'Ir al módulo')} →
                    </button>` : ''}
                <button type="button" class="btn btn-secondary btn-sm" onclick="SicNotif.toggleRead(${item.id})">
                    ${item.is_unread ? '✓ Leída' : '↺ No leída'}
                </button>
                <button type="button" class="btn btn-danger btn-sm" onclick="SicNotif.removeOne(${item.id})">
                    🗑️ Eliminar
                </button>
            </div>`;
    }

    async function selectNotification(id, openDetail = true) {
        state.selectedId = id;
        closeCategoryMenu();
        closeAllCustomSelects();
        if (openDetail) {
            document.getElementById('sic-notif-body')?.classList.add('is-detail-open');
        }

        const item = state.allItems.find(i => i.id === id);
        if (item && item.is_unread) {
            markAsRead(id, false);
        } else {
            renderList();
            renderDetail();
        }
    }

    function closeDetailView() {
        state.selectedId = null;
        document.getElementById('sic-notif-body')?.classList.remove('is-detail-open');
    }

    async function markAsRead(id, toggle = false) {
        const item = state.allItems.find(i => i.id === id);
        if (!item) return;

        item.is_unread = toggle ? !item.is_unread : false;
        computeAndApplyLocalCounts();
        applyLocalFilters();

        try {
            const data = await api(routes.readOne(id), 'PATCH', { toggle });
            item.is_unread = !!data.is_unread;
            updateBell(data.unread_count);
            updateCategoryCounts(data.category_counts);
        } catch (e) {}
    }

    async function toggleRead(id) {
        await markAsRead(id, true);
    }

    async function goToAction(id) {
        const item = state.allItems.find(i => i.id === id);
        if (!item || !item.action_url) return;
        if (item.is_unread) {
            item.is_unread = false;
            computeAndApplyLocalCounts();
            try { await api(routes.readOne(id), 'PATCH', { toggle: false }); } catch (e) {}
        }
        window.location.href = item.action_url;
    }

    async function removeOne(id) {
        state.allItems = state.allItems.filter(i => i.id !== id);
        if (state.selectedId === id) {
            closeDetailView();
        }
        computeAndApplyLocalCounts();
        applyLocalFilters();

        try {
            const data = await api(routes.delOne(id), 'DELETE');
            updateBell(data.unread_count);
            updateCategoryCounts(data.category_counts);
        } catch (e) {}
    }

    function matchesBulkScope(i) {
        if (state.category !== 'all' && i.category !== state.category) return false;
        if (state.schoolId !== 'all' && String(i.school_id) !== String(state.schoolId)) return false;
        if (isAdmin && state.actorRole !== 'all' && (i.actor_role || 'sistema') !== state.actorRole) return false;
        if (isAdmin && state.actorName !== 'all' && (i.actor_name || '') !== state.actorName) return false;
        return true;
    }

    async function markAllRead() {
        state.allItems.forEach(i => {
            if (matchesBulkScope(i)) i.is_unread = false;
        });
        computeAndApplyLocalCounts();
        applyLocalFilters();

        const payload = {
            category: state.category,
            school_id: state.schoolId,
        };
        if (isAdmin) {
            payload.actor_role = state.actorRole;
            payload.actor_name = state.actorName;
        }

        try {
            const data = await api(routes.readAll, 'POST', payload);
            updateBell(data.unread_count);
            updateCategoryCounts(data.category_counts);
        } catch (e) {}
    }

    async function clearNotifications(mode) {
        state.allItems = state.allItems.filter(i => {
            if (!matchesBulkScope(i)) return true;
            return mode === 'read' ? i.is_unread : false;
        });
        closeDetailView();
        computeAndApplyLocalCounts();
        applyLocalFilters();

        const params = new URLSearchParams({ mode });
        if (state.category !== 'all') params.set('category', state.category);
        if (state.schoolId !== 'all') params.set('school_id', state.schoolId);
        if (isAdmin) {
            if (state.actorRole !== 'all') params.set('actor_role', state.actorRole);
            if (state.actorName !== 'all') params.set('actor_name', state.actorName);
        }

        try {
            const data = await api(`${routes.clear}?${params.toString()}`, 'DELETE');
            updateBell(data.unread_count);
            updateCategoryCounts(data.category_counts);
        } catch (e) {}
    }

    function toggleCategoryMenu() {
        closeAllCustomSelects();
        state.catMenuOpen = !state.catMenuOpen;
        document.getElementById('sic-cat-dropdown-menu')?.classList.toggle('is-open', state.catMenuOpen);
    }

    function closeCategoryMenu() {
        state.catMenuOpen = false;
        document.getElementById('sic-cat-dropdown-menu')?.classList.remove('is-open');
    }

    function toggleFilters() {
        closeCategoryMenu();
        closeAllCustomSelects();
        state.filtersOpen = !state.filtersOpen;
        document.getElementById('sic-notif-toolbar')?.classList.toggle('is-open', state.filtersOpen);
        document.getElementById('sic-toggle-filters-btn')?.classList.toggle('is-active', state.filtersOpen);
    }

    function openModal(opts = {}) {
        if (state.isOpen && !opts.category && !opts.status && !opts.selectId) {
            closeModal();
            return;
        }
        if (opts.category) state.category = opts.category;
        if (opts.status) state.status = opts.status;

        document.querySelectorAll('#sic-cat-dropdown-menu .sic-cat-option').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.category === state.category);
        });

        document.getElementById('sic-notif-modal')?.classList.add('is-open');
        state.isOpen = true;
        closeCategoryMenu();
        closeAllCustomSelects();
        refreshWindowsButtonState();

        computeAndApplyLocalCounts();
        applyLocalFilters();
        if (opts.selectId && state.allItems.some(i => i.id === opts.selectId)) {
            selectNotification(opts.selectId, true);
        } else if (!state.loadedFromServer) {
            syncAllFromServer(opts.selectId || null);
        }
    }

    function closeModal() {
        closeCategoryMenu();
        closeAllCustomSelects();
        document.getElementById('sic-notif-modal')?.classList.remove('is-open');
        closeDetailView();
        state.isOpen = false;
    }

    function setCategory(cat) {
        state.category = cat;
        closeCategoryMenu();
        closeDetailView();
        document.querySelectorAll('#sic-cat-dropdown-menu .sic-cat-option').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.category === cat);
        });
        computeAndApplyLocalCounts();
        applyLocalFilters();
    }

    function setGrouping(groupMode) {
        state.grouping = groupMode;
        document.querySelectorAll('.sic-seg-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.group === groupMode);
        });
        renderList();
    }

    function toggleGroup(key) {
        state.collapsedGroups[key] = !state.collapsedGroups[key];
        renderList();
    }

    function onSearchInput() {
        state.search = document.getElementById('sic-filter-search')?.value || '';
        closeDetailView();
        applyLocalFilters();
    }

    function setLoginSummaryMode(mode) {
        const listEl = document.getElementById('sic-login-summary-list');
        const tabNew = document.getElementById('sic-login-tab-new');
        const tabAll = document.getElementById('sic-login-tab-all');
        if (!listEl) return;

        tabNew?.classList.toggle('active', mode === 'new');
        tabAll?.classList.toggle('active', mode === 'all');

        const source = mode === 'new' ? loginNewItems : loginAllUnreadItems;
        listEl.innerHTML = source.map(item => `
            <button type="button" class="sic-login-summary-item" onclick="SicNotif.dismissLoginSummary(); SicNotif.openModal({ selectId: ${item.id} })">
                <span style="font-size:14px; line-height:1.2; flex-shrink:0">${item.icon}</span>
                <div style="min-width:0; flex:1">
                    <div class="sic-login-summary-item-title">${escapeHtml(item.title)}</div>
                    <div class="sic-login-summary-item-meta">
                        ${escapeHtml(item.category_label)}${item.school_name ? ' • ' + escapeHtml(item.school_name) : ''} • ${escapeHtml(item.created_human)}
                    </div>
                </div>
            </button>`).join('');
    }

    let loginSummaryTimer = null;
    function dismissLoginSummary() {
        clearTimeout(loginSummaryTimer);
        const el = document.getElementById('sic-login-summary');
        if (!el || el.classList.contains('is-leaving')) return;
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 280);
    }

    // ── BANNERS FLOTANTES EN SESIÓN CON COLA SECUENCIAL (1 A LA VEZ, SIN DUPLICADOS) ──
    function getBannerDurationMs() {
        const sec = parseInt(state.prefs?.banner_duration_sec, 10);
        return [5, 8, 12, 15].includes(sec) ? sec * 1000 : 8000;
    }
    const bannerQueue = [];
    let activeBannerState = null;

    function updateActiveBannerQueueUI() {
        if (!activeBannerState || !activeBannerState.el) return;
        const badgeEl = activeBannerState.el.querySelector('[data-toast-queue-badge]');
        const nextBtn = activeBannerState.el.querySelector('[data-toast-next-btn]');
        const pending = bannerQueue.length;

        if (badgeEl) {
            if (pending > 0) {
                badgeEl.textContent = `+${pending} por ver`;
                badgeEl.title = `${pending} notificación(es) pendiente(s) por ver`;
                badgeEl.style.display = 'inline-flex';
            } else {
                badgeEl.style.display = 'none';
            }
        }
        if (nextBtn) {
            nextBtn.style.display = pending > 0 ? 'inline-flex' : 'none';
        }
    }

    function scheduleBannerAutoAdvance(bannerState) {
        if (!bannerState || bannerState.closing || bannerState.isPaused) return;
        clearTimeout(bannerState.timer);
        bannerState.startedAt = Date.now();
        bannerState.timer = setTimeout(() => {
            bannerState.advanceNext(240);
        }, Math.max(200, bannerState.remainingMs));
    }

    function syncBannerPauseState(bannerState) {
        if (!bannerState || bannerState.closing) return;
        const shouldPause = !!(bannerState.hoverPaused || bannerState.hiddenPaused);
        bannerState.el?.classList.toggle('is-tab-hidden', !!bannerState.hiddenPaused);

        if (shouldPause && !bannerState.isPaused) {
            bannerState.isPaused = true;
            clearTimeout(bannerState.timer);
            if (bannerState.startedAt !== null) {
                const elapsed = Date.now() - bannerState.startedAt;
                bannerState.remainingMs = Math.max(0, bannerState.remainingMs - elapsed);
                bannerState.startedAt = null;
            }
        } else if (!shouldPause && bannerState.isPaused) {
            bannerState.isPaused = false;
            scheduleBannerAutoAdvance(bannerState);
        }
    }

    function renderNextBanner(item) {
        const stack = document.getElementById('sic-toast-stack');
        if (!stack || !item || !item.id) return;

        if (activeBannerState) {
            clearTimeout(activeBannerState.timer);
            activeBannerState.el?.remove();
            activeBannerState = null;
        }
        stack.innerHTML = '';

        const id = Number(item.id);
        const isCompact = Boolean(state.prefs && state.prefs.compact_mode);
        const toast = document.createElement('div');
        toast.className = isCompact ? 'sic-toast is-compact-toast' : 'sic-toast';
        toast.dataset.notifId = String(id);
        toast.style.borderLeftColor = item.category_color || 'var(--accent)';

        if (isCompact) {
            toast.innerHTML = `
                <span class="sic-compact-ico" style="background:${item.category_bg};color:${item.category_color}" title="${escapeHtml(item.category_label)}">
                    ${item.icon}
                </span>
                <div class="sic-compact-main">
                    <div class="sic-toast-title" title="${escapeHtml(item.title)}">${escapeHtml(item.title)}</div>
                    <div class="sic-compact-sub">
                        <span class="sic-compact-sub-text">${escapeHtml(item.school_name || item.category_label)}</span>
                        <span class="sic-toast-queue-badge" data-toast-queue-badge style="display:none"></span>
                    </div>
                </div>
                <div class="sic-toast-actions">
                    <button type="button" class="sic-mini-btn primary">Detalles</button>
                    ${item.action_url ? `<a href="${escapeHtml(item.action_url)}" class="sic-mini-btn">Ir ↗</a>` : ''}
                    <button type="button" class="sic-toast-next" data-toast-next-btn style="display:none" title="Ver siguiente notificación">→</button>
                    <button type="button" class="sic-toast-close" title="Cerrar avisos flotantes" aria-label="Cerrar avisos flotantes">✕</button>
                </div>
                <div class="sic-toast-progress"><div class="sic-toast-progress-bar"></div></div>
            `;
        } else {
            toast.innerHTML = `
                <div class="sic-toast-head">
                    <div class="sic-toast-meta">
                        <span class="sic-chip" style="background:${item.category_bg};color:${item.category_color}">
                            ${item.icon} ${escapeHtml(item.category_label)}
                        </span>
                        ${item.school_name ? `<span class="sic-chip" style="background:#f3f4f6;color:#374151">🏫 ${escapeHtml(item.school_name)}</span>` : ''}
                    </div>
                    <div class="sic-toast-controls">
                        <span class="sic-toast-queue-badge" data-toast-queue-badge style="display:none"></span>
                        <button type="button" class="sic-toast-next" data-toast-next-btn style="display:none" title="Ver siguiente notificación">Siguiente →</button>
                        <button type="button" class="sic-toast-close" title="Cerrar avisos flotantes" aria-label="Cerrar avisos flotantes">✕</button>
                    </div>
                </div>
                <div class="sic-toast-title">${escapeHtml(item.title)}</div>
                <div class="sic-toast-msg">${escapeHtml(item.message)}</div>
                <div class="sic-toast-actions">
                    <button type="button" class="sic-mini-btn primary">👁️ Ver detalles</button>
                    ${item.action_url ? `<a href="${escapeHtml(item.action_url)}" class="sic-mini-btn">Ir →</a>` : ''}
                </div>
                <div class="sic-toast-progress"><div class="sic-toast-progress-bar"></div></div>
            `;
        }

        const progBar = toast.querySelector('.sic-toast-progress-bar');
        if (progBar) {
            progBar.style.animationDuration = getBannerDurationMs() + 'ms';
        }

        const startsHidden = !!document.hidden;
        const bannerState = {
            id,
            el: toast,
            timer: null,
            remainingMs: getBannerDurationMs(),
            startedAt: null,
            hoverPaused: false,
            hiddenPaused: startsHidden,
            isPaused: startsHidden,
            closing: false,
            dismissedAll: false,
            advanceNext: (leaveDelayMs = 240) => {
                if (bannerState.closing) return;
                bannerState.closing = true;
                clearTimeout(bannerState.timer);
                toast.classList.add('is-leaving');
                setTimeout(() => {
                    toast.remove();
                    if (activeBannerState === bannerState) {
                        activeBannerState = null;
                    }
                    if (!bannerState.dismissedAll && bannerQueue.length > 0) {
                        const nextItem = bannerQueue.shift();
                        renderNextBanner(nextItem);
                    }
                }, leaveDelayMs);
            },
            dismissAll: () => {
                bannerQueue.length = 0;
                bannerState.dismissedAll = true;
                if (bannerState.closing) return;
                bannerState.closing = true;
                clearTimeout(bannerState.timer);
                toast.classList.add('is-leaving');
                setTimeout(() => {
                    toast.remove();
                    if (activeBannerState === bannerState) {
                        activeBannerState = null;
                    }
                }, 220);
            },
        };

        if (startsHidden) {
            toast.classList.add('is-tab-hidden');
        }

        toast.querySelector('.sic-toast-next')?.addEventListener('click', () => {
            bannerState.advanceNext(160);
        });
        toast.querySelector('.sic-toast-close')?.addEventListener('click', () => {
            bannerState.dismissAll();
        });
        toast.querySelector('.sic-mini-btn.primary')?.addEventListener('click', () => {
            bannerState.dismissAll();
            openModal({ selectId: id });
        });

        toast.addEventListener('mouseenter', () => {
            bannerState.hoverPaused = true;
            syncBannerPauseState(bannerState);
        });
        toast.addEventListener('mouseleave', () => {
            bannerState.hoverPaused = false;
            syncBannerPauseState(bannerState);
        });

        activeBannerState = bannerState;
        stack.appendChild(toast);
        updateActiveBannerQueueUI();
        if (!startsHidden) {
            scheduleBannerAutoAdvance(bannerState);
        }
    }

    function showFloatingBanner(item) {
        if (!state.prefs || state.prefs.silent_mode || state.prefs.show_floating_banner === false) return;

        const stack = document.getElementById('sic-toast-stack');
        if (!stack || !item || !item.id) return;

        const id = Number(item.id);
        if (shownBannerIds.has(id)) return;
        if (activeBannerState && Number(activeBannerState.id) === id && !activeBannerState.dismissedAll) return;
        if (bannerQueue.some(queued => Number(queued.id) === id)) return;

        shownBannerIds.add(id);
        persistShownBannerIds(shownBannerIds);

        if (!activeBannerState || activeBannerState.dismissedAll) {
            renderNextBanner(item);
        } else {
            bannerQueue.push(item);
            updateActiveBannerQueueUI();
        }
    }

    // ── NOTIFICACIONES NATIVAS DE WINDOWS (SOLO SI NO ESTÁN ACTIVAS) ──
    function refreshWindowsButtonState() {
        const btn = document.getElementById('sic-win-notif-btn');
        const lbl = document.getElementById('sic-win-notif-label');
        if (!btn || !lbl) return;

        if (!('Notification' in window) || Notification.permission === 'granted') {
            btn.style.display = 'none';
            return;
        }

        btn.style.display = 'inline-flex';
        btn.classList.remove('win-default', 'win-denied');
        lbl.textContent = '🖥️';
        if (Notification.permission === 'denied') {
            btn.classList.add('win-denied');
            btn.title = 'Notificaciones de Windows bloqueadas en el navegador (haz clic para ver cómo activarlas)';
        } else {
            btn.classList.add('win-default');
            btn.title = 'Activar notificaciones de escritorio en Windows';
        }
    }

    async function showWindowsNotification(title, body, url = routes.dashboard, tag = 'sic-notif') {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        if (!state.prefs || state.prefs.silent_mode || state.prefs.windows_desktop === false) {
            return;
        }
        const options = {
            body: body || '',
            icon: winLogoUrl,
            badge: winLogoUrl,
            tag,
            renotify: true,
            data: { url },
        };

        try {
            if ('serviceWorker' in navigator) {
                const reg = await navigator.serviceWorker.getRegistration();
                if (reg && reg.showNotification) {
                    await reg.showNotification(title, options);
                    return;
                }
            }
        } catch (e) {}

        try {
            const n = new Notification(title, options);
            n.onclick = () => {
                window.focus();
                if (url) window.location.href = url;
                n.close();
            };
        } catch (e) {}
    }

    async function requestWindowsPermission() {
        if (!('Notification' in window)) return;
        if (Notification.permission === 'denied') {
            alert('Las notificaciones están bloqueadas en tu navegador. Habilítalas desde el ícono de candado junto a la dirección del sitio.');
            return;
        }

        const result = await Notification.requestPermission();
        refreshWindowsButtonState();
        if (result === 'granted') {
            showWindowsNotification(
                'MacmillanSI CRM — Avisos activados',
                'Recibirás alertas de Windows cuando lleguen recordatorios, tareas, comunicados o recursos.',
                window.location.href,
                'sic-win-enabled'
            );
        }
    }

    function mergeIncomingNotifications(list) {
        if (!Array.isArray(list) || !list.length) return [];
        const existingIds = new Set(state.allItems.map(i => Number(i.id)));
        const added = list.filter(n => !existingIds.has(Number(n.id)));
        if (added.length) {
            state.allItems = [...added.slice().reverse(), ...state.allItems].slice(0, 100);
            computeAndApplyLocalCounts();
            if (state.isOpen) applyLocalFilters();
        }
        return added;
    }

    async function poll() {
        if (state.pollingInFlight) return;
        state.pollingInFlight = true;
        try {
            const data = await api(`${routes.poll}?since_id=${state.latestId}`);
            updateBell(data.unread_count);
            if (data.category_counts) updateCategoryCounts(data.category_counts);

            if (data.latest_id) {
                state.latestId = Math.max(state.latestId, Number(data.latest_id));
            }

            const nuevas = Array.isArray(data.new_notifications) ? data.new_notifications : [];
            const added = mergeIncomingNotifications(nuevas);

            if (added.length > 0 && !state.prefs?.silent_mode) {
                if (state.prefs?.show_floating_banner !== false) {
                    added.forEach(n => showFloatingBanner(n));
                }

                if (state.prefs?.windows_desktop !== false) {
                    if (added.length > 3) {
                        showWindowsNotification(
                            `MacmillanSI CRM: ${added.length} notificaciones nuevas`,
                            added.slice(0, 2).map(n => n.title).join(' • '),
                            routes.dashboard,
                            'sic-batch-' + Date.now()
                        );
                    } else {
                        added.forEach(n => showWindowsNotification(
                            n.title,
                            n.message,
                            n.action_url || routes.dashboard,
                            `sic-notif-${n.id}`
                        ));
                    }
                }
            }
        } catch (e) {
        } finally {
            state.pollingInFlight = false;
        }
    }

    function setupFloatingBell() {
        const slot = document.getElementById('sic-bell-slot');
        const btn = document.getElementById('sic-notif-bell-btn');
        if (!slot || !btn) return;

        let isFloating = false;
        let activeAnim = null;
        let rafPending = false;
        let slotOutByObserver = false;

        const prefersReducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const runFlipTransition = (firstRect, lastRect, enteringFloat) => {
            if (typeof btn.animate !== 'function' || prefersReducedMotion()) return;
            if (!firstRect.width || !firstRect.height || !lastRect.width || !lastRect.height) return;

            if (activeAnim) {
                activeAnim.cancel();
                activeAnim = null;
            }

            const firstCx = firstRect.left + firstRect.width / 2;
            const firstCy = firstRect.top + firstRect.height / 2;
            const lastCx = lastRect.left + lastRect.width / 2;
            const lastCy = lastRect.top + lastRect.height / 2;

            const dx = Math.max(-140, Math.min(140, firstCx - lastCx));
            const dy = Math.max(-90, Math.min(90, firstCy - lastCy));
            const startScale = enteringFloat ? 1.18 : 0.72;

            activeAnim = btn.animate(
                [
                    {
                        transform: `translate(${dx}px, ${dy}px) scale(${startScale})`,
                        opacity: 0.78,
                    },
                    {
                        transform: 'translate(0px, 0px) scale(1)',
                        opacity: 1,
                    },
                ],
                {
                    duration: enteringFloat ? 260 : 300,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                }
            );

            activeAnim.onfinish = () => { activeAnim = null; };
            activeAnim.oncancel = () => { activeAnim = null; };
        };

        const setFloating = (nextFloating, animate = true) => {
            if (nextFloating === isFloating) return;

            const firstRect = btn.getBoundingClientRect();
            isFloating = nextFloating;

            if (nextFloating) {
                const slotRect = slot.getBoundingClientRect();
                if (slotRect.width > 0 && slotRect.height > 0) {
                    slot.style.width = Math.ceil(slotRect.width) + 'px';
                    slot.style.height = Math.ceil(slotRect.height) + 'px';
                }
                btn.classList.add('is-floating');
                document.body.classList.add('sic-bell-is-floating');
            } else {
                btn.classList.remove('is-floating');
                document.body.classList.remove('sic-bell-is-floating');
                slot.style.width = '';
                slot.style.height = '';
            }

            const lastRect = btn.getBoundingClientRect();
            if (animate) {
                runFlipTransition(firstRect, lastRect, nextFloating);
            } else if (activeAnim) {
                activeAnim.cancel();
                activeAnim = null;
            }
        };

        const evaluateFloatingState = (animate = true) => {
            const slotRect = slot.getBoundingClientRect();
            const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;

            let nextFloating = isFloating;
            if (scrollTop <= 6) {
                nextFloating = false;
            } else if (!isFloating) {
                nextFloating = slotOutByObserver || slotRect.bottom < 24;
            } else {
                nextFloating = !(slotRect.top >= 6 && slotRect.bottom <= window.innerHeight);
            }

            if (nextFloating !== isFloating) {
                setFloating(nextFloating, animate);
            }
        };

        const scheduleEvaluate = (animate = true) => {
            if (rafPending) return;
            rafPending = true;
            requestAnimationFrame(() => {
                rafPending = false;
                evaluateFloatingState(animate);
            });
        };

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(
                (entries) => {
                    const entry = entries[0];
                    if (!entry) return;
                    if (entry.intersectionRatio < 0.2 && entry.boundingClientRect.top < 12) {
                        slotOutByObserver = true;
                    } else if (entry.intersectionRatio >= 0.92 || entry.boundingClientRect.top >= 6) {
                        slotOutByObserver = false;
                    }
                    scheduleEvaluate(true);
                },
                { threshold: [0, 0.2, 0.92, 1] }
            );
            observer.observe(slot);
        }

        window.addEventListener('scroll', () => scheduleEvaluate(true), { passive: true });
        window.addEventListener('resize', () => scheduleEvaluate(false), { passive: true });

        evaluateFloatingState(false);
        requestAnimationFrame(() => evaluateFloatingState(false));
    }

    function init() {
        if (window.__sicNotifBooted) return;
        window.__sicNotifBooted = true;

        const nowMs = Date.now();
        state.allItems.forEach((item) => {
            const createdMs = Date.parse(item.created_at || '') || 0;
            const isJustCreated = createdMs > 0 && (nowMs - createdMs) <= 6000;
            if (!isJustCreated) {
                shownBannerIds.add(Number(item.id));
            }
        });
        persistShownBannerIds(shownBannerIds);

        if (!CFG.showLogin) {
        if (!state.prefs?.silent_mode && state.prefs?.show_floating_banner !== false) {
            state.allItems.forEach((item) => {
                const createdMs = Date.parse(item.created_at || '') || 0;
                if (item.is_unread && createdMs > 0 && (nowMs - createdMs) <= 6000 && !shownBannerIds.has(Number(item.id))) {
                    showFloatingBanner(item);
                }
            });
        }
        }

        const backdrop = document.getElementById('sic-notif-modal');
        backdrop?.addEventListener('click', (e) => {
            if (e.target === backdrop) closeModal();
        });
        document.addEventListener('click', (e) => {
            if (state.catMenuOpen && !document.getElementById('sic-cat-dropdown-wrap')?.contains(e.target)) {
                closeCategoryMenu();
            }
            if (state.openSelectKey && !e.target.closest('.sic-cselect')) {
                closeAllCustomSelects();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (state.openSelectKey) closeAllCustomSelects();
                else if (state.catMenuOpen) closeCategoryMenu();
                else if (state.isOpen) closeModal();
            }
        });

        setupFloatingBell();
        computeAndApplyLocalCounts();
        refreshWindowsButtonState();

        const loginBox = document.getElementById('sic-login-summary');
        if (loginBox) {
            loginSummaryTimer = setTimeout(dismissLoginSummary, 22000);
            loginBox.addEventListener('mouseenter', () => clearTimeout(loginSummaryTimer));
            loginBox.addEventListener('mouseleave', () => {
                loginSummaryTimer = setTimeout(dismissLoginSummary, 8000);
            });
        }

        if (CFG.loginWindows) {
            if (!state.prefs?.silent_mode && state.prefs?.windows_desktop !== false && state.prefs?.show_login_summary !== false) {
                setTimeout(() => {
                    showWindowsNotification(
                        CFG.loginWindows.title,
                        CFG.loginWindows.body,
                        routes.dashboard,
                        'sic-login-summary'
                    );
                }, 900);
            }
        }

        startBackgroundPolling();
    }

    function startBackgroundPolling() {
        let usingWorker = false;

        try {
            if (typeof Worker !== 'undefined' && typeof Blob !== 'undefined' && window.URL?.createObjectURL) {
                const workerSrc = 'setInterval(function(){ postMessage("tick"); }, 4000);';
                const blobUrl = URL.createObjectURL(new Blob([workerSrc], { type: 'application/javascript' }));
                const worker = new Worker(blobUrl);
                let revoked = false;
                worker.onmessage = () => {
                    if (!revoked) {
                        revoked = true;
                        URL.revokeObjectURL(blobUrl);
                    }
                    poll();
                };
                worker.onerror = () => {
                    if (!revoked) {
                        revoked = true;
                        URL.revokeObjectURL(blobUrl);
                    }
                    try { worker.terminate(); } catch (e) {}
                    if (!window.__sicNotifPollTimer) {
                        window.__sicNotifPollTimer = setInterval(poll, 4000);
                    }
                };
                window.__sicNotifWorker = worker;
                usingWorker = true;
            }
        } catch (e) {
            usingWorker = false;
        }

        if (!usingWorker) {
            window.__sicNotifPollTimer = setInterval(poll, 4000);
        }

        document.addEventListener('visibilitychange', () => {
            if (activeBannerState) {
                activeBannerState.hiddenPaused = !!document.hidden;
                syncBannerPauseState(activeBannerState);
            }
            if (!document.hidden) poll();
        });
        window.addEventListener('focus', () => poll());
    }

    let modalSilentChoice = Boolean(state.prefs && (state.prefs.silent_mode || state.prefs.show_floating_banner === false));

    function applyPrefsUI() {
        const silent = Boolean(state.prefs && (state.prefs.silent_mode || state.prefs.show_floating_banner === false));
        const compact = Boolean(state.prefs && state.prefs.compact_mode);
        if (document.body) {
            document.body.classList.toggle('sic-notif-compact', compact);
        }
        const silentBtn = document.getElementById('sic-silent-toggle-btn');
        const silentLbl = document.getElementById('sic-silent-toggle-label');
        if (silentBtn) {
            silentBtn.classList.toggle('is-silent', silent);
            silentBtn.title = silent
                ? 'Modo silencioso activo: haz clic para activar avisos con banners'
                : 'Activar modo silencioso (solo bandeja, sin banners)';
        }
        if (silentLbl) {
            silentLbl.textContent = silent ? 'Silenciado' : 'Silenciar';
        }

        if (state.loadedFromServer || state.allItems.length) {
            applyLocalFilters();
        }

        const bellContainers = new Set();
        const badgeEl = document.getElementById('sic-notif-bell-badge');
        if (badgeEl?.parentElement) bellContainers.add(badgeEl.parentElement);
        document.querySelectorAll('#sic-notif-bell-btn, [data-sic-notif-bell], [onclick*="SicNotif.openModal"]').forEach(el => bellContainers.add(el));

        bellContainers.forEach((bellBtn, idx) => {
            let tag = bellBtn.querySelector('.sic-bell-silent-tag');
            if (silent) {
                if (!tag) {
                    tag = document.createElement('span');
                    tag.className = 'sic-bell-silent-tag';
                    tag.textContent = idx === 0 ? '🔕 Silencioso' : '🔕';
                    bellBtn.appendChild(tag);
                }
            } else if (tag) {
                tag.remove();
            }
        });

        if (silent) {
            bannerQueue.length = 0;
            if (activeBannerState) {
                activeBannerState.dismissAll();
            }
            const stack = document.getElementById('sic-toast-stack');
            if (stack) stack.innerHTML = '';
            dismissLoginSummary();
        }
    }

    function setNotificationMode(isSilent) {
        modalSilentChoice = Boolean(isSilent);
        const cardActive = document.getElementById('sic-mode-card-active');
        const cardSilent = document.getElementById('sic-mode-card-silent');
        const subBox = document.getElementById('sic-delivery-subsettings');
        const note = document.getElementById('sic-silent-pause-note');

        if (cardActive) cardActive.classList.toggle('is-selected', !modalSilentChoice);
        if (cardSilent) cardSilent.classList.toggle('is-selected', modalSilentChoice);
        if (subBox) subBox.classList.toggle('is-muted', modalSilentChoice);
        if (note) note.classList.toggle('is-visible', modalSilentChoice);
    }

    function setAllCategories(enabled) {
        document.querySelectorAll('.sic-set-cat').forEach(el => {
            el.checked = Boolean(enabled);
        });
    }

    function syncSettingsFormFromPrefs() {
        const p = state.prefs || {};
        const setChk = (id, val) => { const el = document.getElementById(id); if (el) el.checked = Boolean(val); };
        setNotificationMode(Boolean(p.silent_mode || p.show_floating_banner === false));
        setChk('sic-set-login', p.show_login_summary !== false);
        setChk('sic-set-windows', p.windows_desktop !== false);
        setChk('sic-set-priority', p.only_high_priority);
        setChk('sic-set-compact', p.compact_mode);

        const dur = document.getElementById('sic-set-duration');
        if (dur) dur.value = String([5, 8, 12, 15].includes(Number(p.banner_duration_sec)) ? p.banner_duration_sec : 8);

        const cats = p.categories || {};
        document.querySelectorAll('.sic-set-cat').forEach(el => {
            const slug = el.dataset.category;
            el.checked = cats[slug] !== false;
        });

        const st = document.getElementById('sic-settings-status');
        if (st) st.textContent = '';
    }

    function openSettingsModal() {
        syncSettingsFormFromPrefs();
        const modal = document.getElementById('sic-notif-settings-modal');
        if (modal) modal.classList.add('open');
    }

    function closeSettingsModal() {
        const modal = document.getElementById('sic-notif-settings-modal');
        if (modal) modal.classList.remove('open');
    }

    async function persistSettings(patch) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(routes.settings, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(patch),
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (data && data.settings) {
            state.prefs = data.settings;
            applyPrefsUI();
        }
        return data;
    }

    async function toggleSilentMode() {
        try {
            const nextSilent = !(state.prefs && (state.prefs.silent_mode || state.prefs.show_floating_banner === false));
            await persistSettings({ silent_mode: nextSilent, show_floating_banner: !nextSilent });
        } catch (err) {
            console.error('Error toggling silent mode:', err);
        }
    }

    async function saveSettings() {
        const btn = document.getElementById('sic-settings-save-btn');
        const status = document.getElementById('sic-settings-status');
        if (btn) btn.disabled = true;
        if (status) {
            status.style.color = 'var(--text-muted)';
            status.textContent = 'Guardando...';
        }

        const categories = {};
        document.querySelectorAll('.sic-set-cat').forEach(el => {
            if (el.dataset.category) categories[el.dataset.category] = Boolean(el.checked);
        });

        const payload = {
            silent_mode:          modalSilentChoice,
            compact_mode:         Boolean(document.getElementById('sic-set-compact')?.checked),
            show_floating_banner: !modalSilentChoice,
            banner_duration_sec:  Number(document.getElementById('sic-set-duration')?.value || 8),
            show_login_summary:   Boolean(document.getElementById('sic-set-login')?.checked),
            windows_desktop:      Boolean(document.getElementById('sic-set-windows')?.checked),
            only_high_priority:   Boolean(document.getElementById('sic-set-priority')?.checked),
            categories,
        };

        try {
            await persistSettings(payload);
            if (status) {
                status.style.color = '#047857';
                status.textContent = '✓ Ajustes guardados correctamente.';
            }
            setTimeout(() => closeSettingsModal(), 350);
        } catch (err) {
            console.error('Error saving settings:', err);
            if (status) {
                status.style.color = '#dc2626';
                status.textContent = 'No se pudo guardar. Intenta de nuevo.';
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const settingsModal = document.getElementById('sic-notif-settings-modal');
            if (settingsModal && settingsModal.classList.contains('open')) {
                closeSettingsModal();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        init();
        applyPrefsUI();
    });

    return {
        openModal,
        closeModal,
        toggleCategoryMenu,
        toggleFilters,
        toggleCustomSelect,
        selectFilterOption,
        setCategory,
        setGrouping,
        toggleGroup,
        onSearchInput,
        setLoginSummaryMode,
        selectNotification,
        closeDetailView,
        toggleRead,
        goToAction,
        removeOne,
        markAllRead,
        clearNotifications,
        dismissLoginSummary,
        requestWindowsPermission,
        toggleSilentMode,
        setNotificationMode,
        setAllCategories,
        openSettingsModal,
        closeSettingsModal,
        saveSettings,
    };
})();
})();
