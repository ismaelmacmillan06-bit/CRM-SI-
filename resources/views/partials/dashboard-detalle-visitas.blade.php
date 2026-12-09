{{-- Contenido del modal Sesiones del Dashboard: se carga solo al abrirlo (?detalle=visitas) --}}
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
                        color:#b45309; margin:0 0 8px">⏳ Pendientes ({{ $visitasDetalle['pendientes']->count() }})</div>
            @forelse($visitasDetalle['pendientes'] as $visita)
            <div class="fila-sesion-dash" data-productos="{{ json_encode($visita->productos ?? []) }}" style="display:flex; align-items:center; justify-content:space-between; gap:10px;
                        padding:9px 0; border-bottom:1px solid var(--border)">
                <div style="min-width:0">
                    <div style="font-size:13px; font-weight:600; color:var(--text); white-space:nowrap;
                                overflow:hidden; text-overflow:ellipsis">
                        {{ $visita->school->name ?? 'Colegio eliminado' }}
                    </div>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px">
                        👤 {{ $visita->consultant->user->name ?? 'Sin consultor' }}
                        @if($visita->scheduled_date)
                            · 📅 {{ \Carbon\Carbon::parse($visita->scheduled_date)->format('d/m/Y') }}
                        @endif
                    </div>
                    @include('partials.sesion-chips', ['sesion' => $visita])
                </div>
                <a href="{{ route('visits.edit', $visita->id) }}"
                   style="flex-shrink:0; padding:6px 14px; background:#fef3c7; color:#b45309;
                          border:1px solid #fde68a; border-radius:8px; font-size:12px; font-weight:600;
                          text-decoration:none; transition:all .15s"
                   onmouseover="this.style.background='#b45309';this.style.color='#fff'"
                   onmouseout="this.style.background='#fef3c7';this.style.color='#b45309'">
                    Ir →
                </a>
            </div>
            @empty
            <div class="sin-sesiones-dash" style="font-size:12.5px; color:var(--text-muted); padding:6px 0 14px">Ninguna pendiente. 🎉</div>
            @endforelse

            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
                        color:#16a34a; margin:18px 0 8px">✅ Realizadas ({{ $visitasDetalle['realizadas']->count() }})</div>
            @forelse($visitasDetalle['realizadas'] as $visita)
            <div class="fila-sesion-dash" data-productos="{{ json_encode($visita->productos ?? []) }}" style="display:flex; align-items:center; justify-content:space-between; gap:10px;
                        padding:9px 0; border-bottom:1px solid var(--border)">
                <div style="min-width:0">
                    <div style="font-size:13px; font-weight:600; color:var(--text); white-space:nowrap;
                                overflow:hidden; text-overflow:ellipsis">
                        {{ $visita->school->name ?? 'Colegio eliminado' }}
                    </div>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px">
                        👤 {{ $visita->consultant->user->name ?? 'Sin consultor' }}
                        @if($visita->visit_date)
                            · 📅 {{ \Carbon\Carbon::parse($visita->visit_date)->format('d/m/Y') }}
                        @endif
                    </div>
                    @include('partials.sesion-chips', ['sesion' => $visita])
                </div>
                <a href="{{ route('visits.edit', $visita->id) }}"
                   style="flex-shrink:0; padding:6px 14px; background:#dcfce7; color:#16a34a;
                          border:1px solid #bbf7d0; border-radius:8px; font-size:12px; font-weight:600;
                          text-decoration:none; transition:all .15s"
                   onmouseover="this.style.background='#16a34a';this.style.color='#fff'"
                   onmouseout="this.style.background='#dcfce7';this.style.color='#16a34a'">
                    Ir →
                </a>
            </div>
            @empty
            <div style="font-size:12.5px; color:var(--text-muted); padding:6px 0">Ninguna todavía.</div>
            @endforelse
