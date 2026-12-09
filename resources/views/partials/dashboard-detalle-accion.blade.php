{{-- Contenido del modal de una acción de arranque: se carga solo al abrirlo (?detalle=accion&id=N) --}}

            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
                        color:#16a34a; margin:0 0 8px">✅ Completado ({{ $detalle['done']->count() }})</div>
            @forelse($detalle['done'] as $row)
            <a href="{{ route('schools.show', $row->school_id) }}"
               style="display:flex; flex-direction:column; gap:2px; padding:8px 10px;
                      border-radius:8px; text-decoration:none; border-bottom:1px solid var(--border)"
               onmouseover="this.style.background='#16a34a18'" onmouseout="this.style.background='transparent'">
                <div style="display:flex; align-items:center; gap:10px">
                    <span style="width:8px; height:8px; border-radius:50%; background:#16a34a; flex-shrink:0"></span>
                    <span style="font-size:13px; font-weight:600; color:var(--text); flex:1">{{ $row->school_name }}</span>
                    <span style="font-size:11px; font-weight:600; padding:2px 8px; border-radius:20px;
                                 background:#dcfce7; color:#16a34a">{{ $row->level_name }}</span>
                </div>
                <div style="font-size:11px; color:var(--text-muted); padding-left:18px">
                    👤 {{ $row->consultor_digital ?? 'Sin consultor asignado' }}
                </div>
            </a>
            @empty
            <div style="font-size:12.5px; color:var(--text-muted); padding:6px 0 14px">Ninguno todavía.</div>
            @endforelse

            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
                        color:#dc2626; margin:18px 0 8px">⏳ Pendiente ({{ $detalle['pending']->count() }})</div>
            @forelse($detalle['pending'] as $row)
            <a href="{{ route('schools.show', $row->school_id) }}"
               style="display:flex; flex-direction:column; gap:2px; padding:8px 10px;
                      border-radius:8px; text-decoration:none; border-bottom:1px solid var(--border)"
               onmouseover="this.style.background='#dc262618'" onmouseout="this.style.background='transparent'">
                <div style="display:flex; align-items:center; gap:10px">
                    <span style="width:8px; height:8px; border-radius:50%; background:#dc2626; flex-shrink:0"></span>
                    <span style="font-size:13px; font-weight:600; color:var(--text); flex:1">{{ $row->school_name }}</span>
                    <span style="font-size:11px; font-weight:600; padding:2px 8px; border-radius:20px;
                                 background:#fee2e2; color:#dc2626">{{ $row->level_name }}</span>
                </div>
                <div style="font-size:11px; color:var(--text-muted); padding-left:18px">
                    👤 {{ $row->consultor_digital ?? 'Sin consultor asignado' }}
                </div>
            </a>
            @empty
            <div style="font-size:12.5px; color:var(--text-muted); padding:6px 0">¡Todos completos! 🎉</div>
            @endforelse
