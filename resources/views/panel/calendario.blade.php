@extends('layouts.panel')
@section('titulo', 'Calendario y plazos')
@section('contenido')
<h1>Calendario y plazos</h1><p class="bajada">Agregá una fecha por curso, materia y etapa. Se mostrará en el calendario de los alumnos de ese curso, independientemente de las tareas grupales.</p>
@unless($hayPlazos)<div class="errores"><strong>Falta la tabla del calendario.</strong> Importá en phpMyAdmin el archivo <code>actualizar_plazos_2026.sql</code> y volvé a abrir esta página.</div>@endunless
@if($errors->any())<div class="errores"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="tarjeta"><h2>Agregar plazo</h2><form method="POST" action="/aula/plazos" data-selector-etapas>@csrf <fieldset @disabled(! $hayPlazos)>
<div class="campo"><label for="curso">Curso</label><select id="curso" name="curso" required>@foreach($cursos as $curso)<option value="{{ $curso }}" @selected(old('curso') === $curso)>{{ $curso }}</option>@endforeach</select></div>
<div class="campo"><label for="materia">Materia</label><select id="materia" name="materia" required><option value="">Seleccioná una materia</option>@foreach($materiasEtapas as $materia => $etapas)<option value="{{ $materia }}" @selected(old('materia') === $materia)>{{ $materia }}</option>@endforeach</select></div>
<div class="campo"><label for="etapa">Etapa o entrega</label><select id="etapa" name="etapa" data-seleccionada="{{ old('etapa') }}" required><option value="">Seleccioná primero una materia</option></select></div>
<div class="campo"><label for="descripcion">Indicaciones (opcional)</label><textarea id="descripcion" name="descripcion" maxlength="5000">{{ old('descripcion') }}</textarea></div><div class="campo"><label for="vence_en">Fecha y hora de entrega (hora de Paraguay)</label><input id="vence_en" name="vence_en" type="datetime-local" value="{{ old('vence_en') }}" required></div><button class="btn-p">Agregar plazo</button></fieldset></form></div>
<div class="tarjeta"><h2>Plazos cargados</h2>@forelse($plazos as $p)<details><summary>{{ \Carbon\Carbon::parse($p->vence_en)->format('d/m/Y H:i') }} · {{ $p->curso }} · {{ $p->materia }} · {{ $p->etapa }}</summary><p>{{ $p->descripcion }}</p>
@if(auth()->user()->esAdmin() || $p->docente_id === auth()->id())<form method="POST" action="/aula/plazos/{{ $p->id }}" data-selector-etapas>@csrf @method('PUT')
<div class="campo"><label for="curso-{{ $p->id }}">Curso</label><select id="curso-{{ $p->id }}" name="curso" required>@foreach($cursos as $curso)<option value="{{ $curso }}" @selected($p->curso === $curso)>{{ $curso }}</option>@endforeach</select></div>
<div class="campo"><label for="materia-{{ $p->id }}">Materia</label><select id="materia-{{ $p->id }}" name="materia" required><option value="">Seleccioná una materia</option>@if(! array_key_exists($p->materia, $materiasEtapas))<option value="{{ $p->materia }}" selected>{{ $p->materia }} (guardada anteriormente)</option>@endif @foreach($materiasEtapas as $materia => $etapas)<option value="{{ $materia }}" @selected($p->materia === $materia)>{{ $materia }}</option>@endforeach</select></div>
<div class="campo"><label for="etapa-{{ $p->id }}">Etapa</label><select id="etapa-{{ $p->id }}" name="etapa" data-seleccionada="{{ $p->etapa }}" required><option value="{{ $p->etapa }}" selected>{{ $p->etapa }}</option></select></div>
<div class="campo"><label for="descripcion-{{ $p->id }}">Indicaciones</label><textarea id="descripcion-{{ $p->id }}" name="descripcion" maxlength="5000">{{ $p->descripcion }}</textarea></div><div class="campo"><label for="vence-{{ $p->id }}">Fecha y hora</label><input id="vence-{{ $p->id }}" type="datetime-local" name="vence_en" value="{{ \Carbon\Carbon::parse($p->vence_en)->format('Y-m-d\TH:i') }}" required></div><button class="btn-p">Guardar cambios</button></form>
<form method="POST" action="/aula/plazos/{{ $p->id }}" onsubmit="return confirm('¿Eliminar este plazo?')">@csrf @method('DELETE')<button type="submit" class="btn-s">Eliminar plazo</button></form>@endif</details><hr>@empty<p>Todavía no hay plazos.</p>@endforelse</div>
<p><a href="/aula">Ver calendario del aula</a></p>
<script>
const materiasEtapas = @json($materiasEtapas);
document.querySelectorAll('[data-selector-etapas]').forEach(form => {
    const materia = form.querySelector('[name="materia"]');
    const etapa = form.querySelector('[name="etapa"]');
    function actualizarEtapas(seleccionada = '') {
        etapa.replaceChildren(new Option(materia.value ? 'Seleccioná una etapa' : 'Seleccioná primero una materia', ''));
        const disponibles = Object.hasOwn(materiasEtapas, materia.value) ? materiasEtapas[materia.value] : [];
        if (seleccionada && !disponibles.includes(seleccionada)) {
            etapa.add(new Option(seleccionada + ' (guardada anteriormente)', seleccionada));
        }
        disponibles.forEach(nombre => etapa.add(new Option(nombre, nombre)));
        etapa.value = seleccionada;
    }
    actualizarEtapas(etapa.dataset.seleccionada);
    materia.addEventListener('change', () => actualizarEtapas());
});
</script>
@endsection
