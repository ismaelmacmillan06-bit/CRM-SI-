{{-- Una línea por nivel: materias y grupos. Recibe $f (ficha del docente) --}}
<div class="dc-resumen">
    @forelse($f['cred']['clases'] as $n)
        @php
            $materias = collect($n['materias'])->pluck('materia')->filter()->unique()->values();
            $clases = collect($n['materias'])->flatMap(fn ($m) => $m['clases'])->reject(fn ($c) => $c === 'Sin grado')->unique()->values();
            // Entre más niveles tenga, más corto va cada uno: la tarjeta cerrada no debe crecer
            $niveles = count($f['cred']['clases']);
            $textoMaterias = match (true) {
                $niveles > 2 => '',
                $niveles === 2 && $materias->count() > 1 => $materias->count() . ' materias',
                default => $materias->take(2)->implode(', ') . ($materias->count() > 2 ? ' +' . ($materias->count() - 2) : ''),
            };
            $contar = $clases->count() > ($niveles > 1 ? 2 : 4);
        @endphp
        <span class="{{ $niveles > 2 ? 'dc-muchos' : '' }}" title="{{ $materias->implode(', ') }}{{ $clases->isNotEmpty() ? ' · ' . $clases->implode(', ') : '' }}">
            <span class="badge badge-info">{{ $n['nivel'] }}</span>
            @if($textoMaterias !== '')<em>{{ $textoMaterias }}</em>@endif
            @if($contar)<small>{{ $clases->count() }}<i class="dc-palabra"> grupos</i></small>@elseif($clases->isNotEmpty())<small>{{ $clases->implode(', ') }}</small>@endif
        </span>
    @empty
        @php $niveles = collect($f['puestos'])->flatMap(fn ($p) => $p['niveles'])->unique(); @endphp
        <span>
            @if($niveles->isNotEmpty())
                @foreach($niveles as $nivel)<span class="badge badge-info">{{ $nivel }}</span>@endforeach
                <small>Sin grupos</small>
            @else
                <small>{{ $f['puestos'] ? 'Sin grupos asignados' : 'Sin clases asignadas' }}</small>
            @endif
        </span>
    @endforelse
</div>
