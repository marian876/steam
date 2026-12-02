@extends('layouts.panel')
@section('titulo', 'Cargar P2P')
@section('contenido')
@php
    $valor = fn ($campo) => old($campo, $propuesta[$campo] ?? null);
    $listaDe = function ($campo) use ($propuesta) {
        $v = old($campo, $propuesta[$campo] ?? []);
        if (is_string($v)) {
            $v = json_decode($v, true);
        }
        return is_array($v) ? $v : [];
    };
    $etapasMarcadas = $listaDe('etapa_actual');
    $faltantesMarcados = $listaDe('faltantes');
@endphp
<h1>{{ $hoja ? 'Revisar hoja P2P' : 'Cargar hojas P2P' }}</h1>
<p class="bajada">@if($escaneo){{ $escaneo->curso }} · instancia {{ $escaneo->instancia }} · {{ $escaneo->fecha ? \Carbon\Carbon::parse($escaneo->fecha)->format('d/m/Y') : 'sin fecha' }} · {{ $escaneo->nombre_original }} · @endif<a href="/panel/p2p">Volver al P2P</a></p>
@if(session('aviso'))<div class="aviso">{{ session('aviso') }}</div>@endif
@if($errors->any())<div class="errores"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:16px;align-items:start">
@if($escaneo)
<div class="tarjeta" style="position:sticky;top:12px"><h2>Escaneo</h2>
<iframe src="/panel/p2p/escaneos/{{ $escaneo->id }}/pdf#page={{ (int) ($valor('pagina') ?: 1) }}" title="PDF escaneado del P2P" style="width:100%;height:75vh;border:1px solid var(--linea);border-radius:8px"></iframe>
<p><a href="/panel/p2p/escaneos/{{ $escaneo->id }}/pdf" target="_blank" rel="noopener">Abrir el PDF en otra pestaña</a></p></div>
@endif

<div class="tarjeta"><h2>{{ $hoja ? 'Datos de la hoja' : 'Nueva hoja' }}</h2>
<p>Los datos de la instancia, la fecha y la página vienen propuestos del escaneo. Revisalos con la hoja en papel: la letra a mano puede leerse mal. No escribas nombres de alumnos.</p>
<form method="POST" action="{{ $hoja ? '/panel/p2p/hojas/'.$hoja->id : '/panel/p2p/escaneos/'.$escaneo->id.'/hojas' }}">@csrf @if($hoja) @method('PUT') @endif
<fieldset class="campo"><legend>Encabezado</legend>
<div class="campo"><label for="pagina">Página del PDF</label><input id="pagina" type="number" name="pagina" min="1" max="500" value="{{ $valor('pagina') }}"></div>
<div class="campo"><label for="instancia">Peer to peer evaluation #</label><select id="instancia" name="instancia" required>@foreach([1, 2] as $i)<option value="{{ $i }}" @selected((int) $valor('instancia') === $i)>{{ $i }}</option>@endforeach</select></div>
<div class="campo"><label for="fecha">Date</label><input id="fecha" type="date" name="fecha" value="{{ $valor('fecha') ? \Carbon\Carbon::parse($valor('fecha'))->format('Y-m-d') : '' }}"></div>
<div class="campo"><label for="to">TO (grupo evaluado)</label><select id="to" name="grupo_evaluado_id" required><option value="">Elegir…</option>@foreach($grupos as $g)<option value="{{ $g->id }}" @selected((int) $valor('grupo_evaluado_id') === $g->id)>{{ $g->nombre() }}</option>@endforeach</select></div>
<div class="campo"><label for="from">FROM (grupo evaluador)</label><select id="from" name="grupo_evaluador_id"><option value="">No figura o no se lee</option>@foreach($grupos as $g)<option value="{{ $g->id }}" @selected((int) $valor('grupo_evaluador_id') === $g->id)>{{ $g->nombre() }}</option>@endforeach</select></div>
</fieldset>
<fieldset class="campo"><legend>① Current stage · What did this team bring today?</legend>
@foreach(\App\Support\MarketingSteam::P2P_ETAPAS as $op)<label style="display:block;font-weight:normal"><input type="checkbox" name="etapa_actual[]" value="{{ $op }}" @checked(in_array($op, $etapasMarcadas, true))> {{ $op }}</label>@endforeach
</fieldset>
<fieldset class="campo"><legend>② What is working?</legend>
<div class="campo"><label for="f1">①</label><input id="f1" name="funciona_1" maxlength="1000" value="{{ $valor('funciona_1') }}"></div>
<div class="campo"><label for="f2">②</label><input id="f2" name="funciona_2" maxlength="1000" value="{{ $valor('funciona_2') }}"></div>
</fieldset>
<fieldset class="campo"><legend>③ What is missing?</legend>
@foreach(\App\Support\MarketingSteam::P2P_FALTANTES as $op)<label style="display:block;font-weight:normal"><input type="checkbox" name="faltantes[]" value="{{ $op }}" @checked(in_array($op, $faltantesMarcados, true))> {{ $op }}</label>@endforeach
<div class="campo"><label for="otro">Other: ¿cuál?</label><input id="otro" name="faltante_otro" maxlength="255" value="{{ $valor('faltante_otro') }}"></div>
</fieldset>
<fieldset class="campo"><legend>If this product were on a supermarket shelf… Would you notice it?</legend>
<label style="display:block;font-weight:normal"><input type="radio" name="gondola" value="" @checked(! $valor('gondola'))> Sin marcar</label>
@foreach(\App\Support\MarketingSteam::P2P_GONDOLA as $op)<label style="display:block;font-weight:normal"><input type="radio" name="gondola" value="{{ $op }}" @checked($valor('gondola') === $op)> {{ $op }}</label>@endforeach
<div class="campo"><label for="porque">Explain why</label><textarea id="porque" name="gondola_porque" maxlength="2000">{{ $valor('gondola_porque') }}</textarea></div>
</fieldset>
<div class="campo"><label for="reco">④ Consultant's recommendation</label><textarea id="reco" name="recomendacion" maxlength="3000">{{ $valor('recomendacion') }}</textarea></div>
<div class="campo"><label for="estrellas">⑤ Overall rating (stars)</label><select id="estrellas" name="estrellas"><option value="">Sin marcar</option>@for($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected((int) $valor('estrellas') === $i)>{{ str_repeat('★', $i) }} {{ $i }}</option>@endfor</select></div>
<div class="campo"><label for="firmas">Assessed by: cantidad de firmas</label><input id="firmas" type="number" name="firmas" min="0" max="10" value="{{ $valor('firmas') }}"></div>
<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn-p" name="accion" value="confirmar">Confirmar hoja</button><button class="btn-s" name="accion" value="borrador">Guardar como borrador</button></div>
</form>
@if($hoja)<form method="POST" action="/panel/p2p/hojas/{{ $hoja->id }}" onsubmit="return confirm('¿Eliminar esta hoja cargada? El PDF escaneado se conserva.')" style="margin-top:12px">@csrf @method('DELETE')<button class="btn-s">Eliminar hoja</button></form>@endif
</div>
</div>

@if($escaneo && $hojas->isNotEmpty())
<div class="tarjeta"><h2>Hojas cargadas de este escaneo</h2><div style="overflow-x:auto"><table class="lista"><thead><tr><th scope="col">Página</th><th scope="col">TO</th><th scope="col">FROM</th><th scope="col">Estrellas</th><th scope="col">Estado</th><th scope="col"></th></tr></thead><tbody>
@foreach($hojas as $h)<tr><td>{{ $h->pagina ?? '–' }}</td><td>{{ optional($grupos->get($h->grupo_evaluado_id))->nombre() ?? 'Grupo '.$h->grupo_evaluado_id }}</td><td>{{ $h->grupo_evaluador_id ? (optional($grupos->get($h->grupo_evaluador_id))->nombre() ?? 'Grupo '.$h->grupo_evaluador_id) : '–' }}</td><td>{{ $h->estrellas ? str_repeat('★', $h->estrellas) : '–' }}</td><td>{{ $h->confirmada ? 'Confirmada' : 'Borrador' }}</td><td><a href="/panel/p2p/hojas/{{ $h->id }}">Revisar</a></td></tr>@endforeach
</tbody></table></div></div>
@endif
@endsection
