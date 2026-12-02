@extends('layouts.base')
@section('titulo', 'Tarea')
@section('contenido')
@php($esDocente = auth()->user()->esDocente() && ! $alumnoVista)
@php($esFisica = $tipo === \App\Support\MarketingSteam::TIPO_FISICA)
@php($esEncuesta = $tipo === \App\Support\MarketingSteam::TIPO_ENCUESTA)
@if($alumnoVista)<div class="aviso"><strong>Vista previa de {{ $alumnoVista->nombreCompleto() }}</strong> · Solo lectura. <a href="/panel/vista-alumno/{{ $alumnoVista->id }}">Volver a su panel</a></div>@endif
<h1>{{ $actividad->titulo }}</h1><p class="bajada">{{ $actividad->materia }} · {{ $actividad->vence_en ? \Carbon\Carbon::parse($actividad->vence_en)->format('d/m/Y H:i') : 'Sin fecha' }}@if(! empty($actividad->fecha_a_confirmar)) · <strong>Fecha a confirmar</strong>@endif</p>
@if(session('aviso')) <div class="aviso">{{ session('aviso') }}</div> @endif
@if($errors->any()) <div class="errores"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
<div class="tarjeta"><h2>Consigna</h2><p style="white-space:pre-wrap">{{ $actividad->consigna }}</p></div>
@if($archivosEtapa->isNotEmpty())
<div class="tarjeta"><h2>Files for this stage</h2><ul>@foreach($archivosEtapa as $a)<li><a href="/materiales/{{ $a->id }}">{{ $a->titulo }}</a></li>@endforeach</ul></div>
@endif
@if($esEncuesta)
<div class="tarjeta"><h2>Market Research steps</h2>
<p>@if($pasoActual === 'cuestionario')<strong>Step 1 of 2 · Questionnaire.</strong> Upload your questionnaire. Do not send the survey until a teacher approves it.@else<strong>Step 2 of 2 · Report.</strong> Questionnaire approved{{ $aprobador ? ' by '.$aprobador->nombreCompleto() : '' }} on {{ \Carbon\Carbon::parse($actividad->cuestionario_aprobado_en)->format('d/m/Y') }}. You can now distribute the survey and upload the report.@endif</p>
@if($esDocente)
@if($pasoActual === 'cuestionario')
@if($entregas->contains('paso', 'cuestionario'))<form method="POST" action="/aula/tareas/{{ $actividad->id }}/aprobar-cuestionario" onsubmit="return confirm('¿Aprobar el cuestionario? El grupo podrá distribuir la encuesta y entregar el informe.')">@csrf<button class="btn-p">Aprobar cuestionario</button></form><p>Si hay que corregirlo, dejá la devolución y habilitá una nueva versión.</p>@else<p>El grupo todavía no entregó el cuestionario.</p>@endif
@endif
@endif
</div>
@endif
@php($tituloForm = $esEncuesta ? ($pasoActual === 'cuestionario' ? 'Upload the questionnaire' : 'Upload the report') : ($entregas->isEmpty() ? 'Entregar por el grupo' : 'Enviar una nueva versión'))
@if($alumnoVista && $puedeEntregar)
<div class="tarjeta"><h2>{{ $tituloForm }}</h2>
@if($esFisica)<div class="campo"><label>Photos (front, back and label)</label><input type="file" disabled></div><div class="campo"><label>Improvements applied</label><textarea disabled></textarea></div>@else<div class="campo"><label>Archivo</label><input type="file" disabled></div>@endif
<div class="campo"><label>Comentario (opcional)</label><textarea disabled></textarea></div><button class="btn-p" disabled>Enviar entrega</button><p>El formulario está desactivado en la vista previa.</p></div>
@elseif(auth()->user()->esAlumno() && $puedeEntregar)
<div class="tarjeta"><h2>{{ $tituloForm }}</h2>
<form method="POST" action="/aula/tareas/{{ $actividad->id }}/entregas" enctype="multipart/form-data">@csrf
@if($esFisica)
<p>One person uploads the delivery for the whole group. Upload at least 3 photos of the real packaging (front, back and label), up to 10 photos of 10 MB each. You may add the May digital mockup to compare.</p>
<div class="campo"><label for="fotos">Photos (JPG, PNG or WEBP)</label><input id="fotos" type="file" name="fotos[]" multiple required accept=".jpg,.jpeg,.png,.webp"></div>
<div class="campo"><label for="mejoras">Improvements applied (one line per improvement; in the 1st delivery, the material you used and why it changed from the mockup)</label><textarea id="mejoras" name="mejoras_aplicadas" required maxlength="5000">{{ old('mejoras_aplicadas') }}</textarea></div>
@else
<p>Una persona entrega el trabajo de todo el grupo. Se aceptan PDF, Word, Excel, PowerPoint e imágenes, hasta 20 MB. Las versiones anteriores se conservan.</p>
<div class="campo"><label for="archivo">Archivo</label><input id="archivo" type="file" name="archivo" required accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg"></div>
@endif
<div class="campo"><label for="comentario">Comentario (opcional)</label><textarea id="comentario" name="comentario" maxlength="5000">{{ old('comentario') }}</textarea></div><button class="btn-p">Enviar entrega</button></form></div>
@elseif((auth()->user()->esAlumno() || $alumnoVista) && $entregas->isNotEmpty())
<div class="tarjeta"><h2>Trabajo entregado</h2><p>Lo subió <strong>{{ $entregas->first()->alumno_nombre }} {{ $entregas->first()->alumno_apellido }}</strong> para todo el grupo.@if($esEncuesta && $pasoActual === 'cuestionario') The questionnaire is waiting for approval: do not send the survey yet.@else Consultá al profesor si necesitan corregir la entrega.@endif</p></div>
@endif
@if($esDocente && $entregas->isNotEmpty())
<div class="tarjeta"><h2>Nueva versión</h2>@if($actividad->permite_nueva_entrega)<p>El grupo ya tiene habilitada una nueva entrega.</p>@else<p>Si el grupo debe corregir su trabajo, habilitá una nueva versión{{ $esEncuesta ? ' del paso actual ('.($pasoActual === 'cuestionario' ? 'cuestionario' : 'informe').')' : '' }}. El historial de entregas y devoluciones se conserva.</p><form method="POST" action="/aula/tareas/{{ $actividad->id }}/reabrir">@csrf<button class="btn-p">Habilitar nueva versión</button></form>@endif</div>
@endif
<div class="tarjeta"><h2>Historial y devoluciones</h2>@forelse($entregas as $e)<div>
<p><strong>@if(! empty($e->paso)){{ $e->paso === 'cuestionario' ? 'Questionnaire' : 'Report' }} · @endif Entrega de {{ $e->alumno_nombre }} {{ $e->alumno_apellido }}</strong> · {{ $e->created_at }} · <a href="/aula/entregas/{{ $e->id }}/archivo">{{ $e->nombre_original }}</a></p>
@if($esFisica)
@php($ruta = '/aula/entregas/'.$e->id.'/fotos')
<div style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0"><a href="{{ $ruta }}" target="_blank" rel="noopener"><img src="{{ $ruta }}" alt="Photo 1 of the delivery" style="width:140px;height:140px;object-fit:cover;border-radius:8px;border:1px solid var(--linea)"></a>@foreach($fotos->get($e->id, collect()) as $i => $f)<a href="{{ $ruta }}/{{ $f->id }}" target="_blank" rel="noopener"><img src="{{ $ruta }}/{{ $f->id }}" alt="Photo {{ $i + 2 }} of the delivery" style="width:140px;height:140px;object-fit:cover;border-radius:8px;border:1px solid var(--linea)"></a>@endforeach</div>
@if(! empty($e->mejoras_aplicadas))<p><strong>Improvements applied</strong></p><p style="white-space:pre-wrap">{{ $e->mejoras_aplicadas }}</p>@endif
@endif
@if($e->comentario)<p>{{ $e->comentario }}</p>@endif
@foreach($devoluciones->get($e->id, collect()) as $d)<div><p><strong>Devolución de {{ $d->docente_nombre }} {{ $d->docente_apellido }} · {{ $d->created_at }}</strong></p>@if($d->calificacion !== null && $d->calificacion !== '')<p>Calificación: {{ $d->calificacion }}</p>@endif @if($d->errores)<p>Errores o aspectos a corregir: {{ $d->errores }}</p>@endif @if($d->comentario)<p>Observaciones: {{ $d->comentario }}</p>@endif</div>@endforeach
@if($esDocente)<form method="POST" action="/aula/entregas/{{ $e->id }}/devoluciones">@csrf<p>Completá al menos uno de los campos.</p><div class="campo"><label>Calificación (por ejemplo, 8/10)</label><input name="calificacion" maxlength="100"></div><div class="campo"><label>Errores o aspectos a corregir</label><textarea name="errores" maxlength="10000"></textarea></div><div class="campo"><label>Observaciones</label><textarea name="comentario" maxlength="10000"></textarea></div><button class="btn-p">Guardar devolución</button></form>@endif<hr></div>@empty<p>Todavía no hay entregas.</p>@endforelse</div><p><a href="{{ $alumnoVista ? '/panel/vista-alumno/'.$alumnoVista->id : '/aula' }}">← Volver al aula</a></p>
@endsection
