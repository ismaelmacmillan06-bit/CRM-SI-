@forelse(collect($clases)->groupBy('nivel') as $nivel => $lista)
    @php $estilo = \App\Helpers\Clases::estiloNivel($nivel); @endphp
    <section class="cl-seccion" style="--c: {{ $estilo['color'] }}">
        <h3 class="cl-seccion-titulo">{{ $estilo['icono'] }} {{ $nivel }}
            <small>{{ $lista->count() }} {{ $lista->count() === 1 ? 'clase' : 'clases' }} · {{ $lista->sum('alumnos') }} alumnos</small>
        </h3>
        <div class="cl-rejilla">
            @foreach($lista as $clase)
                <div class="cl-clase">
                    <div class="cl-clase-cabeza">
                        <b>{{ $clase['etiqueta'] }}</b>
                        <span>{{ $clase['alumnos'] }} {{ $clase['alumnos'] === 1 ? 'alumno' : 'alumnos' }}</span>
                    </div>
                    <ul>
                        @forelse($clase['docentes'] as $docente)
                            <li><em>{{ implode(', ', array_unique($docente['materias'])) ?: 'Docente' }}</em>{{ $docente['nombre'] }}</li>
                        @empty
                            <li><em>Sin docente asignado</em></li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
@empty
    <p style="font-size:13px; color:var(--text-muted)">Este colegio todavía no tiene clases formadas (alumnos o docentes con grado).</p>
@endforelse
<div style="display:flex; gap:8px; flex-wrap:wrap">
    <a href="{{ route('schools.students.index', $school) }}" class="btn btn-secondary btn-sm">👨‍🎓 Ver alumnos</a>
    <a href="{{ route('schools.teachers.index', $school) }}" class="btn btn-secondary btn-sm">👨‍🏫 Ver docentes</a>
    <a href="{{ route('schools.show', $school) }}" class="btn btn-secondary btn-sm">🏫 Ver colegio</a>
</div>
