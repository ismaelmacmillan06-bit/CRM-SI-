@extends('layouts.app')

@section('title', 'Nuevo Docente')

@section('content')
<div style="max-width:820px">
    <div class="card">
        <div class="card-header">
            <span class="card-title">👨‍🏫 Registrar nuevo docente</span>
            <a href="{{ route('schools.teachers.index', $school) }}" class="btn btn-secondary btn-sm">← Regresar</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('schools.teachers.store', $school) }}">
                @csrf

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Nombre *</label>
                        <input type="text" name="name" class="form-control"
                               value="{{ old('name') }}" required>
                        @error('name')<small style="color:var(--danger)">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellidos *</label>
                        <input type="text" name="last_name" class="form-control"
                               value="{{ old('last_name') }}" required>
                        @error('last_name')<small style="color:var(--danger)">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control"
                           value="{{ old('email') }}">
                </div>

                @include('teachers._roles-form', ['roles' => old('roles', ['docente']), 'nivelesRol' => old('niveles', []), 'escuela' => $school])

                <div id="zona-clases" data-con-clases="{{ old('bloques.0.clases') ? 1 : 0 }}">
                    @include('teachers._clases-form', ['bloques' => old('bloques', []), 'escuela' => $school])
                </div>
                <div id="zona-sin-clases" class="form-group" hidden>
                    <button type="button" class="btn btn-secondary btn-sm" id="ver-clases">📚 También da clases: capturarlas</button>
                </div>

                <div class="form-group">
                    <label class="form-label">Área</label>
                    <select name="subject" class="form-control">
                        <option value="auto"    {{ old('subject', 'auto') == 'auto' ? 'selected' : '' }}>Automática (según las materias)</option>
                        <option value="ninguno" {{ old('subject') == 'ninguno' ? 'selected' : '' }}>Sin área</option>
                        <option value="ECA"     {{ old('subject') == 'ECA'     ? 'selected' : '' }}>ECA (Español)</option>
                        <option value="ELT"     {{ old('subject') == 'ELT'     ? 'selected' : '' }}>ELT (Inglés)</option>
                        <option value="ambos"   {{ old('subject') == 'ambos'   ? 'selected' : '' }}>Ambos</option>
                    </select>
                </div>

                <div style="margin-bottom:20px">
                    <div style="font-family:'Bricolage Grotesque',sans-serif; font-size:15px; font-weight:600;
                                margin-bottom:16px; padding-bottom:8px; border-bottom:1px solid var(--border)">
                        🔐 Credenciales MEE
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Usuario MEE</label>
                            <input type="text" name="mee_username" class="form-control"
                                   value="{{ old('mee_username') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contraseña MEE</label>
                            <input type="text" name="mee_password" class="form-control"
                                   value="{{ old('mee_password') }}">
                        </div>
                    </div>
                </div>

                <div style="display:flex; gap:10px; justify-content:flex-end">
                    <a href="{{ route('schools.teachers.index', $school) }}" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Registrar Docente</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
