@extends('layouts.app')

@section('title', 'Validar carga — ' . $school->name)

@section('content')
@php
    $nNuevos     = count($resumen['nuevos']);
    $nActualizar = count($resumen['actualizar']);
    $nSinCambios = count($resumen['sin_cambios']);
    $nDuplicados = count($resumen['duplicados']);
@endphp

<div style="display:flex; gap:10px; margin-bottom:24px; align-items:center">
    <a href="{{ route('schools.students.index', $school) }}" class="btn btn-secondary btn-sm">← Regresar sin cargar</a>
</div>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🔍 Validación de carga — {{ $school->name }}</span>
    </div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:14px; margin-bottom:20px">
            <div style="border:1.5px solid #6ee7b7; background:#ecfdf5; border-radius:12px; padding:14px 18px">
                <div style="font-size:24px; font-weight:800; color:#059669">{{ $nNuevos }}</div>
                <div style="font-size:12px; color:#047857; font-weight:600">Nuevos (se crearán)</div>
            </div>
            <div style="border:1.5px solid #fcd34d; background:#fffbeb; border-radius:12px; padding:14px 18px">
                <div style="font-size:24px; font-weight:800; color:#b45309">{{ $nActualizar }}</div>
                <div style="font-size:12px; color:#92400e; font-weight:600">Ya existen con cambios</div>
            </div>
            <div style="border:1.5px solid #e5e7eb; background:#f9fafb; border-radius:12px; padding:14px 18px">
                <div style="font-size:24px; font-weight:800; color:#6b7280">{{ $nSinCambios }}</div>
                <div style="font-size:12px; color:#6b7280; font-weight:600">Ya existen sin cambios</div>
            </div>
            @if($nDuplicados > 0)
            <div style="border:1.5px solid #e5e7eb; background:#f9fafb; border-radius:12px; padding:14px 18px">
                <div style="font-size:24px; font-weight:800; color:#6b7280">{{ $nDuplicados }}</div>
                <div style="font-size:12px; color:#6b7280; font-weight:600">Repetidos en el archivo</div>
            </div>
            @endif
        </div>

        <form method="POST" action="{{ route('schools.students.import-confirm', $school) }}"
              style="display:flex; gap:10px; flex-wrap:wrap; justify-content:flex-end">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <a href="{{ route('schools.students.index', $school) }}" class="btn btn-secondary">Cancelar</a>
            <button type="submit" name="modo" value="solo_nuevos" class="btn btn-primary"
                    {{ $nNuevos === 0 ? 'disabled' : '' }}>
                Solo cargar nuevos ({{ $nNuevos }})
            </button>
            <button type="submit" name="modo" value="nuevos_y_actualizar" class="btn btn-danger"
                    {{ ($nNuevos + $nActualizar) === 0 ? 'disabled' : '' }}>
                Cargar nuevos y actualizar existentes ({{ $nNuevos + $nActualizar }})
            </button>
        </form>
    </div>
</div>

<div class="card" style="overflow:hidden">
    <div class="card-header" style="flex-wrap:wrap; gap:6px">
        <span class="card-title">📋 Detalle del archivo</span>
        <span style="font-size:13px; color:var(--text-muted)">Abre cada grupo para revisarlo</span>
    </div>
    @include('students._carga-grupos', ['grupos' => $grupos])
</div>
@endsection
