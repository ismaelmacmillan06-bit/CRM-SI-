{{-- Nivel · Materia · Grado · Grupo. Recibe $grupos = Clases::agrupar(...) y opcional $titulos --}}
@include('partials.clases-estilos')
@php
    // Un renglón por materia (los grados con los mismos grupos van juntos)
    $renglones = \App\Helpers\Clases::renglones($grupos);
    // Con muchas clases se muestran las primeras y el resto bajo demanda
    $visibles = count($renglones) > 5 ? 4 : count($renglones);
    $ocultas = count($renglones) - $visibles;
@endphp
@if($renglones)
    <div class="cl-lista">
        @if($titulos ?? false)
            <div class="cl-fila cl-titulos"><span>Nivel</span><span>Materia</span><span>Grado</span><span>Grupo</span></div>
        @endif
        <div class="cl-filas">
        @foreach($renglones as $r)
            <div class="cl-fila {{ $r['repiteMateria'] ? 'cl-sigue' : ($r['repiteNivel'] ? '' : 'cl-nivel') }} {{ $loop->index >= $visibles ? 'cl-oculta' : '' }}">
                <span class="{{ $r['repiteNivel'] ? 'cl-rep' : '' }}"><span class="badge badge-info">{{ $r['nivel'] }}</span></span>
                <span class="{{ $r['repiteMateria'] ? 'cl-rep' : '' }}">{{ $r['materia'] !== '' ? $r['materia'] : '—' }}</span>
                <span><strong>{{ $r['grado'] !== '' ? $r['grado'] : '—' }}</strong></span>
                <span class="cl-gruposl">
                    @forelse($r['grupos'] as $grupo)
                        <span class="badge badge-gray">{{ $grupo }}</span>
                    @empty
                        <span style="color:var(--text-muted)">—</span>
                    @endforelse
                </span>
            </div>
        @endforeach
        </div>
        @if($ocultas)
            @php $texto = 'Ver ' . $ocultas . ' renglones más ▾'; @endphp
            <button type="button" class="cl-mas" aria-expanded="false" data-texto="{{ $texto }}">{{ $texto }}</button>
        @endif
    </div>
@else
    <span style="font-size:13px; color:var(--text-muted)">Sin clases asignadas.</span>
@endif
