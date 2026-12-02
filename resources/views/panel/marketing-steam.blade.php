@extends('layouts.panel')
@section('titulo', 'Marketing STEAM 3° BATAN')
@section('contenido')
<h1>Marketing · STEAM 3° BATAN</h1>
<p class="bajada">Etapas del año como tareas grupales de 3° BATAN A y B, con sus archivos y fechas por curso. <a href="/panel/p2p?anio={{ $anio }}">Ir al P2P y su tablero</a> · <a href="/panel/modulos/marketing">Archivos de Marketing</a></p>
@if(session('aviso'))<div class="aviso">{{ session('aviso') }}</div>@endif
@if($errors->any())<div class="errores"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@unless($hayEsquema)<div class="errores"><strong>Faltan las tablas de Marketing STEAM.</strong> Importá en phpMyAdmin el archivo <code>database/instalacion/actualizar_marketing_steam_2026.sql</code> y volvé a abrir esta página.</div>@endunless

<div class="tarjeta"><h2>Año {{ $anio }}</h2>
<form method="GET" action="/panel/marketing-steam" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap"><div class="campo" style="margin:0"><label for="anio-ver">Ver otro año</label><input id="anio-ver" type="number" name="anio" value="{{ $anio }}" min="2020" max="2100" style="width:120px"></div><button class="btn-s">Ver</button></form>
<p>Grupos de 3° BATAN A y B activos en {{ $anio }}: <strong>{{ $grupos->count() }}</strong>.@if($grupos->isEmpty()) Creá primero los grupos en Configuración › Grupos.@endif</p>
<form method="POST" action="/panel/marketing-steam/etapas">@csrf<input type="hidden" name="anio" value="{{ $anio }}"><button class="btn-p" @disabled(! $hayEsquema || $grupos->isEmpty())>Crear las 9 etapas para {{ $anio }}</button></form>
<p class="ayuda">Crea una tarea por etapa para cada grupo, los plazos del calendario de cada curso y los archivos de cada etapa. Se puede repetir sin duplicar: solo agrega lo que falta (por ejemplo, un grupo nuevo).</p>
</div>

@if($pendientes->isNotEmpty())
<div class="tarjeta"><h2>Cuestionarios esperando aprobación</h2><p>Ningún grupo distribuye la encuesta hasta que la profe de Marketing o la de Matemática apruebe el cuestionario.</p><ul>
@foreach($pendientes as $t)<li><a href="/aula/tareas/{{ $t->id }}">{{ optional($grupos->get($t->grupo_id))->nombre() ?? 'Grupo' }}</a></li>@endforeach
</ul></div>
@endif

<div class="tarjeta"><h2>Etapas y fechas por curso</h2>
<p>Cambiar la fecha la actualiza en las tareas de todos los grupos del curso y en el calendario. Marcá «a confirmar» mientras la fecha no esté cerrada: los alumnos lo ven junto a la fecha.</p>
<div style="overflow-x:auto"><table class="lista"><thead><tr><th scope="col">Etapa</th>@foreach($cursos as $curso)<th scope="col">{{ $curso }}</th>@endforeach</tr></thead><tbody>
@foreach($etapas as $clave => $etapa)
<tr><td><strong>{{ \Illuminate\Support\Str::after($etapa['titulo'], 'Marketing · ') }}</strong><br><small>{{ ['archivo' => 'Entrega de archivo', 'fisica' => 'Entrega física: fotos y mejoras', 'encuesta' => 'Cuestionario con aprobación y después informe'][$etapa['tipo']] }}</small></td>
@foreach($cursos as $curso) @php($c = $tabla[$clave][$curso])
<td>@if($c['tareas'])
<form method="POST" action="/panel/marketing-steam/fechas">@csrf @method('PUT')<input type="hidden" name="anio" value="{{ $anio }}"><input type="hidden" name="etapa" value="{{ $clave }}"><input type="hidden" name="curso" value="{{ $curso }}">
<input type="datetime-local" name="vence_en" required value="{{ $c['vence_en'] ? \Carbon\Carbon::parse($c['vence_en'])->format('Y-m-d\TH:i') : '' }}" aria-label="Fecha de {{ $etapa['titulo'] }} para {{ $curso }}">
<label style="display:block;font-weight:normal"><input type="checkbox" name="a_confirmar" value="1" @checked($c['a_confirmar'])> a confirmar</label>
<button class="btn-s">Guardar</button></form>
<small>{{ $c['entregadas'] }} de {{ $c['tareas'] }} grupos entregaron</small>
@else<small>Sin tareas · propuesta {{ \Carbon\Carbon::parse($anio.'-'.$etapa['fecha'])->format('d/m') }}{{ $etapa['a_confirmar'] ? ' (a confirmar)' : '' }}</small>@endif</td>
@endforeach</tr>
@endforeach
</tbody></table></div></div>
@endsection
