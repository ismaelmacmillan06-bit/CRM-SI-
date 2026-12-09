{{-- Contenido del modal Tickets del Dashboard: se carga solo al abrirlo (?detalle=tickets) --}}
            @php
                $ticketSecciones = [
                    [
                        'key'    => 'abiertos',
                        'titulo' => '🔴 Abiertos',
                        'color'  => '#dc2626',
                        'bg'     => '#fee2e2',
                        'border' => '#fecaca',
                        'vacio'  => 'Ningún ticket abierto. 🎉',
                    ],
                    [
                        'key'    => 'en_proceso',
                        'titulo' => '🟡 En proceso',
                        'color'  => '#b45309',
                        'bg'     => '#fef3c7',
                        'border' => '#fde68a',
                        'vacio'  => 'Ningún ticket en proceso.',
                    ],
                    [
                        'key'    => 'resueltos',
                        'titulo' => '✅ Resueltos',
                        'color'  => '#16a34a',
                        'bg'     => '#dcfce7',
                        'border' => '#bbf7d0',
                        'vacio'  => 'Ningún ticket resuelto todavía.',
                    ],
                ];
            @endphp

            @foreach($ticketSecciones as $secIdx => $sec)
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px;
                            color:{{ $sec['color'] }}; margin:{{ $secIdx === 0 ? '0' : '18px' }} 0 8px">
                    {{ $sec['titulo'] }} ({{ $ticketsDetalle[$sec['key']]->count() }})
                </div>
                @forelse($ticketsDetalle[$sec['key']] as $ticket)
                <div class="fila-ticket-dash" data-productos="{{ json_encode($ticket->productos ?? []) }}"
                     style="display:flex; align-items:center; justify-content:space-between; gap:10px;
                            padding:9px 0; border-bottom:1px solid var(--border)">
                    <div style="min-width:0; flex:1">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap">
                            <span style="font-size:13px; font-weight:600; color:var(--text)">
                                {{ $ticket->title }}
                            </span>
                            @if($ticket->priority === 'high')
                                <span style="font-size:10.5px; font-weight:600; padding:1px 7px; border-radius:999px; background:#fee2e2; color:#dc2626">🔴 Alta</span>
                            @elseif($ticket->priority === 'medium')
                                <span style="font-size:10.5px; font-weight:600; padding:1px 7px; border-radius:999px; background:#fef3c7; color:#b45309">🟡 Media</span>
                            @else
                                <span style="font-size:10.5px; font-weight:600; padding:1px 7px; border-radius:999px; background:#f3f4f6; color:#4b5563">🟢 Baja</span>
                            @endif
                        </div>
                        <div style="font-size:11px; color:var(--text-muted); margin-top:2px">
                            🏫 {{ $ticket->school->name ?? 'Colegio eliminado' }}
                            · 👤 {{ $ticket->consultant->user->name ?? 'Sin consultor' }}
                            @if($ticket->created_at)
                                · 📅 {{ $ticket->created_at->format('d/m/Y') }}
                            @endif
                        </div>
                        @if($ticket->description)
                        <div style="font-size:11.5px; color:var(--text-muted); margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis">
                            {{ Str::limit($ticket->description, 90) }}
                        </div>
                        @endif
                        @if(!empty($ticket->productos))
                        <div style="display:flex; gap:4px; flex-wrap:wrap; margin-top:4px">
                            @foreach($ticket->productos as $producto)
                                @php [$ico, $color] = \App\Models\Visit::PRODUCTO_ESTILOS[$producto] ?? ['📦', '#64748b']; @endphp
                                <span style="display:inline-flex; align-items:center; gap:3px; padding:1px 7px; border-radius:999px;
                                             font-size:10.5px; font-weight:600; white-space:nowrap; color:{{ $color }};
                                             background:color-mix(in srgb, {{ $color }} 12%, transparent)">{{ $ico }} {{ $producto }}</span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    <a href="{{ route('tickets.show', $ticket->id) }}"
                       style="flex-shrink:0; padding:6px 14px; background:{{ $sec['bg'] }}; color:{{ $sec['color'] }};
                              border:1px solid {{ $sec['border'] }}; border-radius:8px; font-size:12px; font-weight:600;
                              text-decoration:none; transition:all .15s"
                       onmouseover="this.style.background='{{ $sec['color'] }}';this.style.color='#fff'"
                       onmouseout="this.style.background='{{ $sec['bg'] }}';this.style.color='{{ $sec['color'] }}'">
                        Ir →
                    </a>
                </div>
                @empty
                <div style="font-size:12.5px; color:var(--text-muted); padding:6px 0 14px">{{ $sec['vacio'] }}</div>
                @endforelse
            @endforeach
