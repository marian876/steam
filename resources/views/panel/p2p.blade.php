@extends('layouts.panel')
@section('titulo', 'P2P Marketing')
@section('contenido')
@php($fmt = fn ($v) => $v === null ? '–' : number_format($v, 1, ',', '.'))
<h1>P2P · Design – Evolution Book</h1>
<p class="bajada">La evaluación entre pares sigue en papel. Subí el PDF escaneado, cargá cada hoja mirando el escaneo y confirmala: el tablero solo cuenta hojas confirmadas. Los nombres de los alumnos no se guardan, solo la cantidad de firmas. <a href="/panel/marketing-steam?anio={{ $anio }}">Volver a las etapas</a> · <a href="/panel/p2p/formulario">Descargar el formulario para imprimir</a></p>
@if(session('aviso'))<div class="aviso">{{ session('aviso') }}</div>@endif
@if($errors->any())<div class="errores"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@unless($hayEsquema)<div class="errores"><strong>Faltan las tablas del P2P.</strong> Importá en phpMyAdmin <code>database/instalacion/actualizar_marketing_steam_2026.sql</code>.</div>@endunless

<div class="tarjeta"><h2>Subir formularios escaneados</h2>
<form method="POST" action="/panel/p2p/escaneos" enctype="multipart/form-data">@csrf<fieldset @disabled(! $hayEsquema)>
<div class="campo"><label for="curso">Curso que evaluó</label><select id="curso" name="curso" required>@foreach($cursos as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select></div>
<div class="campo"><label for="instancia">Instancia (#)</label><select id="instancia" name="instancia" required><option value="1">1 · después de la 1ª entrega física</option><option value="2">2 · después de la 2ª entrega física</option></select></div>
<div class="campo"><label for="fecha">Fecha del formulario</label><input id="fecha" type="date" name="fecha"></div>
<div class="campo"><label for="archivo">PDF escaneado (máximo 30 MB)</label><input id="archivo" type="file" name="archivo" required accept=".pdf"></div>
<button class="btn-p">Subir y cargar hojas</button></fieldset></form>
@if($escaneos->isNotEmpty())<h3>Escaneos de {{ $anio }}</h3><ul>@foreach($escaneos as $e) @php($h = $hojasPorEscaneo->get($e->id))
<li><a href="/panel/p2p/escaneos/{{ $e->id }}">{{ $e->curso }} · instancia {{ $e->instancia }} · {{ $e->fecha ? \Carbon\Carbon::parse($e->fecha)->format('d/m/Y') : 'sin fecha' }}</a> · {{ $h ? (int) $h->confirmadas.' confirmadas de '.(int) $h->total.' hojas' : 'sin hojas cargadas' }}</li>@endforeach</ul>@endif
</div>

<div class="tarjeta"><h2>Tablero {{ $anio }}</h2>
<form method="GET" action="/panel/p2p" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap"><div class="campo" style="margin:0"><label for="anio-ver">Año</label><input id="anio-ver" type="number" name="anio" value="{{ $anio }}" min="2020" max="2100" style="width:120px"></div><button class="btn-s">Ver</button></form>
@if($totalHojas === 0)<p>Todavía no hay hojas confirmadas de grupos de {{ $anio }}.</p>@else
<p>{{ $totalHojas }} hojas confirmadas.</p>

<h3>Por curso</h3>
<div style="overflow-x:auto"><table class="lista"><thead><tr><th scope="col">Curso</th><th scope="col">Instancia</th><th scope="col">Hojas</th><th scope="col">3 faltantes más marcados (tema para la clase)</th><th scope="col">Lo notarían en la góndola</th><th scope="col">Recomendaciones: concretas · breves · vacías</th><th scope="col">«What is working»: concretas · breves · vacías</th></tr></thead><tbody>
@foreach($tablero['cursos'] as $curso => $instancias) @foreach($instancias as $inst => $c) @continue($c['hojas'] === 0)
<tr><td>{{ $curso }}</td><td>{{ $inst }}</td><td>{{ $c['hojas'] }}</td>
<td>@forelse($c['top'] as $item => $n){{ $item }} ({{ $n }})@if(! $loop->last) · @endif @empty – @endforelse</td>
<td>{{ $c['definitely'] === null ? '–' : $c['definitely'].' % Definitely' }}</td>
<td>{{ $c['calidad']['concreta'] }} · {{ $c['calidad']['breve'] }} · {{ $c['calidad']['vacia'] }}</td>
<td>{{ $c['funciona']['concreta'] }} · {{ $c['funciona']['breve'] }} · {{ $c['funciona']['vacia'] }}</td></tr>
@endforeach @endforeach
</tbody></table></div>
<p class="ayuda">Breve: una o dos palabras, como «cute» o «healthy». Antes de la próxima evaluación conviene mostrar un ejemplo de feedback útil: «The brown and cream colours make it look homemade, which fits a premium brownie mix.»</p>

<h3>Por grupo</h3>
<div style="overflow-x:auto"><table class="lista"><thead><tr><th scope="col">Grupo</th><th scope="col">Estrellas inst. 1</th><th scope="col">Estrellas inst. 2</th><th scope="col">Diferencia</th><th scope="col">Avance de etapa (1 → 2)</th><th scope="col">Mejoras aplicadas (faltantes de la 1 que ya no se marcan)</th><th scope="col">Siguen faltando</th><th scope="col">Faltantes nuevos</th></tr></thead><tbody>
@foreach($tablero['grupos'] as $g)
<tr><td>{{ $g['grupo']->nombre() }}</td>
<td>{{ $fmt($g['estrellas1']) }} <small>({{ $g['n1'] }} hojas)</small></td>
<td>{{ $fmt($g['estrellas2']) }} <small>({{ $g['n2'] }} hojas)</small></td>
<td>@if($g['diferencia'] === null)–@else<strong>{{ $g['diferencia'] > 0 ? '+' : '' }}{{ $fmt($g['diferencia']) }}</strong>@endif</td>
<td>{{ $g['etapa1'] ?? '–' }} → {{ $g['etapa2'] ?? '–' }}</td>
<td>@if($g['n2'] === 0)<small>Falta la instancia 2</small>@else{{ implode(', ', $g['resueltos']) ?: '–' }}@endif</td>
<td>{{ implode(', ', $g['n2'] === 0 ? $g['faltantes1'] : $g['persisten']) ?: '–' }}</td>
<td>{{ implode(', ', $g['nuevos']) ?: '–' }}</td></tr>
@endforeach
</tbody></table></div>
<p class="ayuda">Un faltante cuenta como mejora aplicada cuando algún evaluador lo marcó en la instancia 1 y ningún evaluador lo marca en la 2. La etapa es la más avanzada que marcó algún evaluador.</p>
@endif
</div>
@endsection
