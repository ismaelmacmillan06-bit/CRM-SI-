@extends('layouts.app')

@section('title', 'Revisar docentes — ' . $school->name)

@section('content')
@php
    $nuevos = collect($docentes)->filter(fn ($d) => $d['existente'] === null)->count();
    $yaExisten = count($docentes) - $nuevos;
    $totalAvisos = collect($docentes)->sum(fn ($d) => count($d['avisos'])) + count($errores);
@endphp
@include('partials.clases-estilos')
<style>
    .pv-rejilla { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,430px),1fr)); gap:14px; align-items:start; margin-bottom:20px; }
    .pv-card { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:16px; min-width:0; }
    .pv-cabeza { display:flex; justify-content:space-between; gap:10px; align-items:flex-start; margin-bottom:10px; }
    .pv-avisos { margin:10px 0 0; padding:8px 10px 8px 26px; border-radius:8px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:12px; }
    .pv-modos { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:10px; margin-bottom:16px; }
    .pv-modos label { display:flex; gap:10px; padding:12px; border:1px solid var(--border); border-radius:10px; background:#fff; cursor:pointer; font-size:12.5px; }
    .pv-modos label:has(input:checked) { border-color:var(--accent); background:#fff8f6; }
    .pv-modos strong { display:block; font-size:13.5px; }
</style>

<div style="margin-bottom:16px">
    <h2 style="font-family:'Bricolage Grotesque',sans-serif; font-size:22px">Revisa antes de guardar</h2>
    <p style="font-size:13px; color:var(--text-muted)">Todavía no se ha guardado nada. Comprueba que cada docente tenga sus materias, grados y grupos.</p>
</div>

<p style="font-size:13px; margin-bottom:16px">
    <strong>{{ count($docentes) }}</strong> docentes en el archivo ·
    <span class="badge badge-success">{{ $nuevos }} nuevos</span>
    <span class="badge badge-warning">{{ $yaExisten }} ya existen</span>
    @if($totalAvisos)<span class="badge badge-danger">{{ $totalAvisos }} avisos</span>@endif
</p>

@if(!empty($avisosConfirmacion))
    <div style="margin-bottom:16px; padding:14px 16px; border-radius:10px; background:#fffbeb; border:1px solid #f59e0b; color:#92400e; font-size:13px" data-persistent>
        <strong>⚠️ Revisa estos avisos antes de confirmar:</strong>
        <ul style="margin:6px 0 0 18px; line-height:1.55">
            @foreach($avisosConfirmacion as $av)<li>{{ $av }}</li>@endforeach
        </ul>
    </div>
@endif

@if($errores)
    <div class="alert alert-danger" data-persistent>
        <strong>Renglones que no se importarán:</strong>
        <ul style="margin:6px 0 0 18px">@foreach($errores as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="pv-rejilla">
    @foreach($docentes as $d)
    <div class="pv-card">
        <div class="pv-cabeza">
            <div style="min-width:0">
                <div style="font:700 15px 'Bricolage Grotesque',sans-serif; overflow-wrap:anywhere">{{ $d['name'] }} {{ $d['last_name'] }}</div>
                <div style="font-size:12px; color:var(--text-muted); overflow-wrap:anywhere">
                    {{ $d['email'] ?: ($d['username'] ?: 'Sin correo') }} · {{ $d['password'] !== '' ? 'con contraseña' : 'sin contraseña' }}
                </div>
                @if($d['roles'])
                    <div style="margin-top:4px; display:flex; gap:4px; flex-wrap:wrap">
                        @foreach($d['roles'] as $rol)<span class="badge {{ \App\Models\Teacher::ROLE_BADGES[$rol] ?? 'badge-gray' }}">{{ \App\Models\Teacher::ROLES[$rol] ?? $rol }}{{ !empty($d['niveles_rol'][$rol]) && !isset(\App\Models\Teacher::NIVEL_FIJO[$rol]) ? ' · ' . implode(', ', $d['niveles_rol'][$rol]) : '' }}</span>@endforeach
                    </div>
                @endif
            </div>
            <span class="badge {{ $d['existente'] ? 'badge-warning' : 'badge-success' }}">{{ $d['existente'] ? 'Ya existe' : 'Nuevo' }}</span>
        </div>
        @if($d['clases'] === [] && array_diff($d['roles'], ['docente']))
            <span style="font-size:13px; color:var(--text-muted)">Sin grupos: solo su puesto.</span>
        @else
            @include('partials.clases-docente', ['grupos' => \App\Helpers\Clases::agrupar($d['clases']), 'titulos' => true])
        @endif
        @if($d['avisos'])
            <ul class="pv-avisos">@foreach(array_unique($d['avisos']) as $a)<li>{{ $a }}</li>@endforeach</ul>
        @endif
    </div>
    @endforeach
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('schools.teachers.import-confirm', $school) }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($yaExisten)
                <div style="font-weight:600; margin-bottom:8px">¿Qué hacemos con los {{ $yaExisten }} que ya existen?</div>
                <div class="pv-modos">
                    <label><input type="radio" name="modo" value="agregar" checked><span><strong>Agregar clases</strong>Conserva las que tienen y suma las del archivo. Actualiza contraseña y correo si vienen.</span></label>
                    <label><input type="radio" name="modo" value="reemplazar"><span><strong>Reemplazar clases</strong>Se quedan solo las del archivo.</span></label>
                    <label><input type="radio" name="modo" value="solo_nuevos"><span><strong>No tocarlos</strong>Solo se registran los nuevos.</span></label>
                </div>
            @else
                <input type="hidden" name="modo" value="solo_nuevos">
            @endif
            @if(!empty($avisosConfirmacion))
                <label style="display:flex; align-items:flex-start; gap:10px; padding:12px 14px; margin-bottom:14px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:13px; cursor:pointer">
                    <input type="checkbox" name="confirmar_avisos" value="1" required style="margin-top:2px; accent-color:var(--accent); width:16px; height:16px; flex:none">
                    <span><strong>Confirmo que revisé los avisos anteriores</strong> y deseo importar estos docentes con los niveles, materias o grados indicados en el archivo.</span>
                </label>
            @endif
            <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap">
                <a href="{{ route('schools.teachers.index', $school) }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">✅ Confirmar e importar</button>
            </div>
        </form>
    </div>
</div>
@endsection
