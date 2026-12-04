<?php

namespace App\Http\Controllers;

use App\Support\EditorGuias;
use App\Support\MarketingSteam;
use App\Support\PromptsSitioWeb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ModuloController extends Controller
{
    public const MODULOS = ['contabilidad', 'marketing', 'business-administration', 'economics'];

    public function mostrar(string $pagina)
    {
        abort_unless(in_array($pagina, self::MODULOS, true), 404);

        return $this->responderGuia($pagina, PromptsSitioWeb::de($pagina)->html());
    }

    public function crearPlanilla()
    {
        $html = file_get_contents(resource_path('site/crear-planilla.html'));

        return $this->responderGuia('contabilidad', PromptsSitioWeb::de('contabilidad')->conCambios($html), false);
    }

    private function responderGuia(string $pagina, string $html, bool $incluirMateriales = true)
    {
        if ($incluirMateriales && $pagina === MarketingSteam::MODULO) {
            $html = $this->materialesMarketing($html);
        } elseif ($incluirMateriales && Schema::hasTable('archivos_modulos')) {
            $archivos = DB::table('archivos_modulos')->where('modulo', $pagina)->where('activo', true)->orderBy('id')->get();
            if ($archivos->isNotEmpty()) {
                $bloque = '<div class="cuerpo" style="margin-top:26px;max-width:none"><h3>Archivos para descargar</h3><ul>';
                foreach ($archivos as $archivo) {
                    $bloque .= '<li><a href="/materiales/'.(int) $archivo->id.'">'.e($archivo->titulo).'</a></li>';
                }
                $bloque .= '</ul></div>';
                $html = preg_replace('/<\/section>/', $bloque.'</section>', $html, 1);
            }
        }

        $usuario = auth()->user();
        $puedeEditar = EditorGuias::puedeEditar($usuario, $pagina);
        $prompts = [];
        if ($puedeEditar && PromptsSitioWeb::hayTabla()) {
            foreach (PromptsSitioWeb::de($pagina)->actuales() as $clave => $prompt) {
                $prompts[$clave] = [
                    'titulo' => $prompt['titulo'], 'descripcion' => $prompt['descripcion'],
                    'texto' => $prompt['texto'], 'firma' => EditorGuias::firmaPrompt($prompt),
                ];
            }
        }
        $configuracion = json_encode([
            'modulo' => $pagina,
            'habilitado' => EditorGuias::disponible(),
            'puedeEditar' => $puedeEditar,
            'esDocente' => $usuario && $usuario->activo !== false && $usuario->esDocente(),
            'csrf' => $puedeEditar ? csrf_token() : null,
            'paginas' => EditorGuias::contenidos($pagina),
            'prompts' => $prompts,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $editor = '<link rel="stylesheet" href="/_aux/editor-guias.css"><script>window.STEAM_EDITOR='.$configuracion.';</script><script src="/_aux/editor-guias.js" defer></script>';
        $html = str_ireplace('</body>', $editor.'</body>', $html);

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    }

    private function materialesMarketing(string $html): string
    {
        $archivos = Schema::hasTable('archivos_modulos')
            ? DB::table('archivos_modulos')->where('modulo', MarketingSteam::MODULO)->orderBy('id')->get()
            : collect();
        $porEtapa = [];
        foreach (MarketingSteam::plantillas() as $plantilla) {
            $registrado = $archivos->firstWhere('archivo', $plantilla['archivo']);
            if (($registrado && ! $registrado->activo) || ! Storage::disk('local')->exists($plantilla['archivo'])) {
                continue;
            }
            $destino = str_contains($plantilla['archivo'], 'Colour_and_Typography') ? 'colores' : $plantilla['etapa'];
            $url = $registrado ? '/materiales/'.$registrado->id : '/materiales/marketing/'.basename($plantilla['archivo']);
            $porEtapa[$destino][] = ['titulo' => $plantilla['titulo'], 'url' => $url];
        }
        $rutasIncluidas = array_column(MarketingSteam::plantillas(), 'archivo');
        foreach ($archivos as $archivo) {
            if (! $archivo->activo || in_array($archivo->archivo, $rutasIncluidas, true) || ! Storage::disk('local')->exists($archivo->archivo)) {
                continue;
            }
            $etapa = $archivo->etapa ?? 'general';
            $porEtapa[$etapa][] = ['titulo' => $archivo->titulo, 'url' => '/materiales/'.$archivo->id];
        }
        foreach (['general', 'mkt-0', 'mkt-1', 'mkt-2', 'mkt-3', 'colores', 'mkt-4-1', 'mkt-4-2', 'mkt-4-3', 'mkt-5', 'mkt-6'] as $etapa) {
            $items = $porEtapa[$etapa] ?? [];
            $bloque = '';
            if ($items) {
                $bloque = '<div class="nota"><strong>Descargá los materiales para este paso</strong><ul>';
                foreach ($items as $item) {
                    $bloque .= '<li><a href="'.e($item['url']).'">'.e($item['titulo']).'</a></li>';
                }
                $bloque .= '</ul></div>';
            }
            $html = str_replace('<!-- materiales:'.$etapa.' -->', $bloque, $html);
        }

        return $html;
    }

    public function descargarPlantillaMarketing(string $nombre)
    {
        foreach (MarketingSteam::plantillas() as $plantilla) {
            if (basename($plantilla['archivo']) !== $nombre) {
                continue;
            }
            if (Schema::hasTable('archivos_modulos') && DB::table('archivos_modulos')->where('modulo', MarketingSteam::MODULO)->where('archivo', $plantilla['archivo'])->where('activo', false)->exists()) {
                abort(404);
            }
            abort_unless(Storage::disk('local')->exists($plantilla['archivo']), 404);

            return Storage::disk('local')->download($plantilla['archivo'], $nombre);
        }

        abort(404);
    }

    public function panel(string $pagina)
    {
        $guia = PromptsSitioWeb::de($pagina);
        abort_unless(in_array($pagina, self::MODULOS, true), 404);
        if (EditorGuias::disponible()) {
            abort_unless(EditorGuias::puedeEditar(auth()->user(), $pagina), 403);
        }

        return view('panel.modulo', [
            'guia' => $guia, 'prompts' => $guia->actuales(),
            'hayPrompts' => PromptsSitioWeb::hayTabla(),
            'hayArchivos' => Schema::hasTable('archivos_modulos'),
            'archivos' => Schema::hasTable('archivos_modulos') ? DB::table('archivos_modulos')->where('modulo', $pagina)->orderByDesc('id')->get() : collect(),
        ]);
    }

    public function guardar(Request $request, string $pagina)
    {
        abort_unless(in_array($pagina, self::MODULOS, true), 404);
        if (EditorGuias::disponible()) {
            abort_unless(EditorGuias::puedeEditar($request->user(), $pagina), 403);
        }
        abort_unless(Schema::hasTable('archivos_modulos'), 503, 'Falta importar el SQL de módulos.');
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:180'],
            'etapa' => ['nullable', 'string', Rule::in(array_keys(MarketingSteam::etapas()))],
            'archivo' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,webp', 'max:20480'],
        ]);
        $archivo = $request->file('archivo')->store('materiales-modulos', 'local');
        abort_unless($archivo, 500);
        $fila = [
            'modulo' => $pagina, 'titulo' => $datos['titulo'], 'archivo' => $archivo,
            'nombre_original' => basename($request->file('archivo')->getClientOriginalName()),
            'activo' => true, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ];
        if (Schema::hasColumn('archivos_modulos', 'etapa')) {
            $fila['etapa'] = $pagina === MarketingSteam::MODULO ? ($datos['etapa'] ?? null) : null;
        }
        DB::table('archivos_modulos')->insert($fila);

        return back()->with('aviso', 'Archivo agregado a la guía.');
    }

    public function estado(string $pagina, int $archivo)
    {
        if (EditorGuias::disponible()) {
            abort_unless(EditorGuias::puedeEditar(auth()->user(), $pagina), 403);
        }
        $item = DB::table('archivos_modulos')->where('modulo', $pagina)->where('id', $archivo)->first();
        abort_unless($item, 404);
        DB::table('archivos_modulos')->where('id', $archivo)->update(['activo' => ! $item->activo, 'updated_at' => now()]);

        return back()->with('aviso', 'Visibilidad del archivo actualizada.');
    }

    public function descargar(int $archivo)
    {
        abort_unless(Schema::hasTable('archivos_modulos'), 404);
        $item = DB::table('archivos_modulos')->where('id', $archivo)->where('activo', true)->first();
        abort_unless($item && Storage::disk('local')->exists($item->archivo), 404);

        return Storage::disk('local')->download($item->archivo, $item->nombre_original);
    }
}
