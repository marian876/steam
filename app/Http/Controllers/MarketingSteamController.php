<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Support\ConfiguracionAula;
use App\Support\MarketingSteam;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Panel docente de Marketing · STEAM 3° BATAN: etapas y fechas por curso,
 * aprobación de cuestionarios y P2P en papel (escaneos, carga y tablero).
 */
class MarketingSteamController extends Controller
{
    private function esquema(): void
    {
        abort_unless(MarketingSteam::hayEsquema(), 503, 'Falta importar el SQL de Marketing STEAM (actualizar_marketing_steam_2026.sql).');
    }

    private function anio(Request $request): int
    {
        $anio = (int) $request->query('anio', 0);
        if ($anio >= 2020 && $anio <= 2100) {
            return $anio;
        }
        $ultimo = Grupo::where('curso', 'like', '3%')->whereRaw('UPPER(TRIM(especialidad)) = ?', ['BATAN'])->max('anio');

        return $ultimo ? (int) $ultimo : (int) now('America/Asuncion')->year;
    }

    private function cursos(): array
    {
        return array_map(fn ($s) => MarketingSteam::curso($s), MarketingSteam::SECCIONES);
    }

    /* ---------------- Etapas y fechas ---------------- */

    public function index(Request $request)
    {
        $hayEsquema = MarketingSteam::hayEsquema();
        $anio = $this->anio($request);
        $grupos = MarketingSteam::grupos($anio);
        $cursoDe = $grupos->mapWithKeys(fn ($g) => [$g->id => ConfiguracionAula::cursoGrupo($g)]);
        $tareas = $hayEsquema ? DB::table('aula_tareas')->whereIn('grupo_id', $grupos->pluck('id'))->whereNotNull('etapa')->get() : collect();
        $entregadas = DB::table('aula_entregas')->whereIn('tarea_id', $tareas->pluck('id'))->distinct()->pluck('tarea_id')->flip();

        $tabla = [];
        foreach (MarketingSteam::etapas() as $clave => $etapa) {
            foreach ($this->cursos() as $curso) {
                $delCurso = $tareas->where('etapa', $clave)->filter(fn ($t) => ($cursoDe[$t->grupo_id] ?? null) === $curso);
                $primera = $delCurso->sortBy('vence_en')->first();
                $tabla[$clave][$curso] = [
                    'tareas' => $delCurso->count(),
                    'entregadas' => $delCurso->filter(fn ($t) => $entregadas->has($t->id))->count(),
                    'vence_en' => $primera ? $primera->vence_en : null,
                    'a_confirmar' => $primera ? (bool) $primera->fecha_a_confirmar : (bool) $etapa['a_confirmar'],
                ];
            }
        }

        $pendientes = collect();
        if ($hayEsquema) {
            $conCuestionario = DB::table('aula_entregas')->where('paso', 'cuestionario')->pluck('tarea_id')->flip();
            $pendientes = $tareas->where('tipo', MarketingSteam::TIPO_ENCUESTA)->whereNull('cuestionario_aprobado_en')
                ->filter(fn ($t) => $conCuestionario->has($t->id))->values();
        }

        return view('panel.marketing-steam', [
            'hayEsquema' => $hayEsquema, 'anio' => $anio, 'grupos' => $grupos->keyBy('id'),
            'etapas' => MarketingSteam::etapas(), 'cursos' => $this->cursos(), 'tabla' => $tabla,
            'pendientes' => $pendientes,
        ]);
    }

    public function crearEtapas(Request $request)
    {
        $this->esquema();
        $datos = $request->validate(['anio' => ['required', 'integer', 'min:2020', 'max:2100']]);
        if (MarketingSteam::grupos((int) $datos['anio'])->isEmpty()) {
            return back()->withErrors(['anio' => 'No hay grupos activos de 3° BATAN A o B en '.$datos['anio'].'. Creá los grupos primero en Configuración › Grupos.']);
        }
        $nuevas = MarketingSteam::crearEtapas((int) $datos['anio'], $request->user()->id);

        return redirect('/panel/marketing-steam?anio='.$datos['anio'])
            ->with('aviso', $nuevas ? "Se crearon {$nuevas} tareas de Marketing para 3° BATAN A y B." : 'Las etapas ya estaban creadas; no se duplicó nada.');
    }

    public function cambiarFecha(Request $request)
    {
        $this->esquema();
        $datos = $request->validate([
            'anio' => ['required', 'integer', 'min:2020', 'max:2100'],
            'etapa' => ['required', Rule::in(array_keys(MarketingSteam::etapas()))],
            'curso' => ['required', Rule::in($this->cursos())],
            'vence_en' => ['required', 'date'],
            'a_confirmar' => ['nullable', 'boolean'],
        ]);
        $n = MarketingSteam::cambiarFecha($datos['etapa'], $datos['curso'], (int) $datos['anio'],
            Carbon::parse($datos['vence_en'], 'America/Asuncion'), $request->boolean('a_confirmar'));

        return back()->with('aviso', "Fecha actualizada para {$datos['curso']} ({$n} tareas).");
    }

    /* ---------------- P2P: escaneos y carga ---------------- */

    public function p2p(Request $request)
    {
        $hayEsquema = MarketingSteam::hayEsquema();
        $anio = $this->anio($request);
        $grupos = MarketingSteam::grupos($anio)->keyBy('id');
        $escaneos = $hayEsquema ? DB::table('p2p_escaneos')->whereIn('curso', $this->cursos())
            ->where(fn ($q) => $q->whereYear('fecha', $anio)->orWhere(fn ($q) => $q->whereNull('fecha')->whereYear('created_at', $anio)))
            ->orderByDesc('id')->get() : collect();
        $hojasPorEscaneo = $hayEsquema ? DB::table('p2p_evaluaciones')->whereIn('escaneo_id', $escaneos->pluck('id'))
            ->select('escaneo_id', DB::raw('COUNT(*) as total'), DB::raw('SUM(confirmada) as confirmadas'))->groupBy('escaneo_id')->get()->keyBy('escaneo_id') : collect();
        $evaluaciones = $hayEsquema ? DB::table('p2p_evaluaciones')->where('confirmada', true)->whereIn('grupo_evaluado_id', $grupos->keys())->get() : collect();

        return view('panel.p2p', [
            'hayEsquema' => $hayEsquema, 'anio' => $anio, 'cursos' => $this->cursos(), 'grupos' => $grupos,
            'escaneos' => $escaneos, 'hojasPorEscaneo' => $hojasPorEscaneo,
            'tablero' => $this->tablero($evaluaciones, $grupos), 'totalHojas' => $evaluaciones->count(),
        ]);
    }

    public function subirEscaneo(Request $request)
    {
        $this->esquema();
        $datos = $request->validate([
            'curso' => ['required', Rule::in($this->cursos())],
            'instancia' => ['required', Rule::in([1, 2])],
            'fecha' => ['nullable', 'date'],
            'archivo' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:30720'],
        ]);
        $ruta = $request->file('archivo')->store('p2p', 'local');
        abort_unless($ruta, 500);
        $id = DB::table('p2p_escaneos')->insertGetId([
            'curso' => $datos['curso'], 'instancia' => (int) $datos['instancia'], 'fecha' => $datos['fecha'] ?? null,
            'archivo' => $ruta, 'nombre_original' => basename($request->file('archivo')->getClientOriginalName()),
            'subido_por' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect('/panel/p2p/escaneos/'.$id)->with('aviso', 'Escaneo subido. Cargá cada hoja mirando el PDF.');
    }

    public function escaneo(int $escaneo)
    {
        $this->esquema();
        $item = DB::table('p2p_escaneos')->where('id', $escaneo)->first();
        abort_unless($item, 404);
        $hojas = DB::table('p2p_evaluaciones')->where('escaneo_id', $escaneo)->orderBy('pagina')->orderBy('id')->get();
        $anio = (int) Carbon::parse($item->fecha ?? $item->created_at)->year;
        $grupos = MarketingSteam::grupos($anio)->keyBy('id');
        $sugerido = $this->sugerirGrupos($item, $hojas, $grupos);

        return view('panel.p2p-escaneo', [
            'escaneo' => $item, 'hojas' => $hojas, 'grupos' => $grupos, 'hoja' => null,
            'propuesta' => [
                'instancia' => $item->instancia, 'fecha' => $item->fecha, 'pagina' => ($hojas->max('pagina') ?? 0) + 1,
                'grupo_evaluado_id' => $sugerido, 'grupo_evaluador_id' => null,
            ],
        ]);
    }

    /** Propone como grupo evaluado el primero del curso del escaneo que todavía no tiene hoja cargada. */
    private function sugerirGrupos(object $escaneo, Collection $hojas, Collection $grupos): ?int
    {
        $cargados = $hojas->pluck('grupo_evaluado_id')->all();
        $delCurso = $grupos->filter(fn ($g) => ConfiguracionAula::cursoGrupo($g) === $escaneo->curso);
        $libre = $delCurso->first(fn ($g) => ! in_array($g->id, $cargados));

        return $libre->id ?? null;
    }

    public function pdf(int $escaneo)
    {
        $this->esquema();
        $item = DB::table('p2p_escaneos')->where('id', $escaneo)->first();
        abort_unless($item && Storage::disk('local')->exists($item->archivo), 404);

        return Storage::disk('local')->response($item->archivo, $item->nombre_original, ['Content-Type' => 'application/pdf']);
    }

    private function validarHoja(Request $request): array
    {
        $datos = $request->validate([
            'instancia' => ['required', Rule::in([1, 2])],
            'fecha' => ['nullable', 'date'],
            'pagina' => ['nullable', 'integer', 'min:1', 'max:500'],
            'grupo_evaluado_id' => ['required', 'integer', Rule::exists('grupos', 'id')],
            'grupo_evaluador_id' => ['nullable', 'integer', Rule::exists('grupos', 'id'), 'different:grupo_evaluado_id'],
            'etapa_actual' => ['nullable', 'array'],
            'etapa_actual.*' => [Rule::in(MarketingSteam::P2P_ETAPAS)],
            'funciona_1' => ['nullable', 'string', 'max:1000'],
            'funciona_2' => ['nullable', 'string', 'max:1000'],
            'faltantes' => ['nullable', 'array'],
            'faltantes.*' => [Rule::in(MarketingSteam::P2P_FALTANTES)],
            'faltante_otro' => ['nullable', 'string', 'max:255'],
            'gondola' => ['nullable', Rule::in(MarketingSteam::P2P_GONDOLA)],
            'gondola_porque' => ['nullable', 'string', 'max:2000'],
            'recomendacion' => ['nullable', 'string', 'max:3000'],
            'estrellas' => ['nullable', 'integer', 'min:1', 'max:5'],
            'firmas' => ['nullable', 'integer', 'min:0', 'max:10'],
            'accion' => ['required', Rule::in(['borrador', 'confirmar'])],
        ], [
            'grupo_evaluador_id.different' => 'El grupo evaluador (FROM) no puede ser el mismo que el evaluado (TO).',
        ]);
        $fila = collect($datos)->except(['accion', 'etapa_actual', 'faltantes'])->all();
        $fila['etapa_actual'] = json_encode(array_values($datos['etapa_actual'] ?? []));
        $fila['faltantes'] = json_encode(array_values($datos['faltantes'] ?? []));
        $fila['confirmada'] = $datos['accion'] === 'confirmar';

        return $fila;
    }

    public function guardarHoja(Request $request, int $escaneo)
    {
        $this->esquema();
        abort_unless(DB::table('p2p_escaneos')->where('id', $escaneo)->exists(), 404);
        $fila = $this->validarHoja($request);
        DB::table('p2p_evaluaciones')->insert($fila + [
            'escaneo_id' => $escaneo, 'cargado_por' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect('/panel/p2p/escaneos/'.$escaneo)->with('aviso', $fila['confirmada'] ? 'Hoja confirmada. Seguí con la próxima.' : 'Hoja guardada como borrador; no cuenta en el tablero hasta confirmarla.');
    }

    public function editarHoja(int $hoja)
    {
        $this->esquema();
        $item = DB::table('p2p_evaluaciones')->where('id', $hoja)->first();
        abort_unless($item, 404);
        $escaneo = $item->escaneo_id ? DB::table('p2p_escaneos')->where('id', $item->escaneo_id)->first() : null;
        $anio = (int) Carbon::parse($item->fecha ?? ($escaneo->fecha ?? $item->created_at))->year;

        return view('panel.p2p-escaneo', [
            'escaneo' => $escaneo, 'hojas' => $escaneo ? DB::table('p2p_evaluaciones')->where('escaneo_id', $escaneo->id)->orderBy('pagina')->orderBy('id')->get() : collect([$item]),
            'grupos' => MarketingSteam::grupos($anio)->keyBy('id'), 'hoja' => $item, 'propuesta' => (array) $item,
        ]);
    }

    public function actualizarHoja(Request $request, int $hoja)
    {
        $this->esquema();
        $item = DB::table('p2p_evaluaciones')->where('id', $hoja)->first();
        abort_unless($item, 404);
        DB::table('p2p_evaluaciones')->where('id', $hoja)->update($this->validarHoja($request) + ['updated_at' => now()]);

        return redirect($item->escaneo_id ? '/panel/p2p/escaneos/'.$item->escaneo_id : '/panel/p2p')->with('aviso', 'Hoja actualizada.');
    }

    public function eliminarHoja(int $hoja)
    {
        $this->esquema();
        $item = DB::table('p2p_evaluaciones')->where('id', $hoja)->first();
        abort_unless($item, 404);
        DB::table('p2p_evaluaciones')->where('id', $hoja)->delete();

        return redirect($item->escaneo_id ? '/panel/p2p/escaneos/'.$item->escaneo_id : '/panel/p2p')->with('aviso', 'Hoja eliminada.');
    }

    /* ---------------- Tablero ---------------- */

    private static function lista(?string $json): array
    {
        $valor = json_decode((string) $json, true);

        return is_array($valor) ? $valor : [];
    }

    /** Etapa más avanzada marcada por los evaluadores (orden del formulario; Nothing yet es la más baja). */
    private static function etapaMaxima(Collection $evaluaciones): ?string
    {
        $orden = ['Nothing yet', 'Brand Name', 'Logo', 'Packaging Sketch/Digital Mockup', 'Real Prototype', 'Label', 'Finished Packaging'];
        $max = -1;
        foreach ($evaluaciones as $e) {
            foreach (self::lista($e->etapa_actual) as $etapa) {
                $max = max($max, (int) array_search($etapa, $orden, true));
            }
        }

        return $max >= 0 ? $orden[$max] : null;
    }

    private function tablero(Collection $evaluaciones, Collection $grupos): array
    {
        $porGrupo = [];
        foreach ($grupos as $grupo) {
            $propias = $evaluaciones->where('grupo_evaluado_id', $grupo->id);
            if ($propias->isEmpty()) {
                continue;
            }
            $i1 = $propias->where('instancia', 1);
            $i2 = $propias->where('instancia', 2);
            $f1 = $i1->flatMap(fn ($e) => self::lista($e->faltantes))->unique()->values()->all();
            $f2 = $i2->flatMap(fn ($e) => self::lista($e->faltantes))->unique()->values()->all();
            $e1 = $i1->whereNotNull('estrellas')->avg('estrellas');
            $e2 = $i2->whereNotNull('estrellas')->avg('estrellas');
            $porGrupo[] = [
                'grupo' => $grupo, 'curso' => ConfiguracionAula::cursoGrupo($grupo),
                'n1' => $i1->count(), 'n2' => $i2->count(),
                'estrellas1' => $e1, 'estrellas2' => $e2, 'diferencia' => ($e1 !== null && $e2 !== null) ? $e2 - $e1 : null,
                'resueltos' => $i2->isNotEmpty() ? array_values(array_diff($f1, $f2)) : [],
                'persisten' => $i2->isNotEmpty() ? array_values(array_intersect($f1, $f2)) : [],
                'nuevos' => array_values(array_diff($f2, $f1)), 'faltantes1' => $f1,
                'etapa1' => self::etapaMaxima($i1), 'etapa2' => self::etapaMaxima($i2),
            ];
        }

        $porCurso = [];
        foreach ($this->cursos() as $curso) {
            $ids = $grupos->filter(fn ($g) => ConfiguracionAula::cursoGrupo($g) === $curso)->keys()->all();
            foreach ([1, 2] as $inst) {
                $evs = $evaluaciones->where('instancia', $inst)->filter(fn ($e) => in_array($e->grupo_evaluado_id, $ids));
                $conteo = $evs->flatMap(fn ($e) => self::lista($e->faltantes))->countBy()->sortDesc();
                $conGondola = $evs->whereNotNull('gondola');
                $calidad = $evs->map(fn ($e) => MarketingSteam::calidadFeedback($e->recomendacion))->countBy();
                $funciona = $evs->flatMap(fn ($e) => [$e->funciona_1, $e->funciona_2])->map(fn ($t) => MarketingSteam::calidadFeedback($t))->countBy();
                $porCurso[$curso][$inst] = [
                    'hojas' => $evs->count(),
                    'top' => $conteo->take(3)->all(),
                    'definitely' => $conGondola->count() ? round(100 * $conGondola->where('gondola', 'Definitely')->count() / $conGondola->count()) : null,
                    'calidad' => ['concreta' => $calidad->get('concreta', 0), 'breve' => $calidad->get('breve', 0), 'vacia' => $calidad->get('vacia', 0)],
                    'funciona' => ['concreta' => $funciona->get('concreta', 0), 'breve' => $funciona->get('breve', 0), 'vacia' => $funciona->get('vacia', 0)],
                ];
            }
        }

        return ['grupos' => $porGrupo, 'cursos' => $porCurso];
    }
}
