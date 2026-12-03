<?php

namespace App\Http\Controllers;

use App\Models\PromptSitioWeb;
use App\Models\User;
use App\Support\EditorGuias;
use App\Support\PromptsSitioWeb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditorGuiasController extends Controller
{
    public function guardar(Request $request, string $modulo, string $pagina): JsonResponse
    {
        abort_unless(EditorGuias::puedeEditar($request->user(), $modulo), 403);
        abort_unless(in_array($pagina, EditorGuias::paginas($modulo), true), 404);

        $datos = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'ediciones' => ['present', 'array', 'max:150'],
            'ediciones.*' => ['required', 'array:indice,origen,etiqueta,html,eliminado'],
            'ediciones.*.indice' => ['required', 'integer', 'min:0', 'max:500', 'distinct'],
            'ediciones.*.origen' => ['present', 'string', 'max:12000'],
            'ediciones.*.etiqueta' => ['required', Rule::in(['H1', 'H2', 'H3', 'H4', 'P', 'DIV', 'OL', 'UL'])],
            'ediciones.*.html' => ['present', 'nullable', 'string', 'max:30000'],
            'ediciones.*.eliminado' => ['required', 'boolean'],
            'agregados' => ['present', 'array', 'max:50'],
            'agregados.*' => ['required', 'array:tipo,html,ancla,origen,etiqueta'],
            'agregados.*.tipo' => ['required', Rule::in(['p', 'h3', 'ul', 'ol'])],
            'agregados.*.html' => ['present', 'nullable', 'string', 'max:30000'],
            'agregados.*.ancla' => ['nullable', 'integer', 'min:0', 'max:500'],
            'agregados.*.origen' => ['nullable', 'string', 'max:12000'],
            'agregados.*.etiqueta' => ['nullable', Rule::in(['H1', 'H2', 'H3', 'H4', 'P', 'DIV', 'OL', 'UL'])],
            'prompts' => ['sometimes', 'array', 'max:20'],
            'prompts.*' => ['required', 'array:clave,firma,titulo,descripcion,texto'],
            'prompts.*.clave' => ['required', 'string', 'max:120', 'distinct'],
            'prompts.*.firma' => ['required', 'string', 'size:64'],
            'prompts.*.titulo' => ['required', 'string', 'max:180'],
            'prompts.*.descripcion' => ['required', 'string', 'max:1000'],
            'prompts.*.texto' => ['required', 'string', 'max:60000'],
        ]);
        foreach ($datos['ediciones'] as &$edicion) {
            $edicion['html'] = EditorGuias::limpiarHtml($edicion['html'] ?? '');
            if (in_array($edicion['etiqueta'], ['H1', 'H2'], true)) {
                abort_if($edicion['eliminado'] || trim(strip_tags($edicion['html'])) === '', 422, 'El título de la página debe conservar texto.');
            }
        }
        unset($edicion);
        foreach ($datos['agregados'] as &$agregado) {
            $agregado['html'] = EditorGuias::limpiarHtml($agregado['html'] ?? '');
        }
        unset($agregado);
        $contenido = json_encode(['ediciones' => $datos['ediciones'], 'agregados' => $datos['agregados']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        abort_if(strlen($contenido) > 500000, 422, 'El contenido de la página es demasiado extenso.');

        $guia = PromptsSitioWeb::de($modulo);
        if (! empty($datos['prompts'])) {
            abort_unless(PromptsSitioWeb::hayTabla(), 503, 'Falta instalar la tabla de prompts.');
            foreach ($datos['prompts'] as $prompt) {
                abort_unless(in_array($prompt['clave'], EditorGuias::promptsPagina($modulo, $pagina), true), 422, 'El prompt no pertenece a esta página.');
                foreach ($guia->automaticos($prompt['clave']) as $automatico) {
                    abort_unless(str_contains($prompt['texto'], $automatico), 422, 'El prompt debe conservar el texto automático: '.$automatico);
                }
            }
        }

        $version = DB::transaction(function () use ($modulo, $pagina, $datos, $contenido, $request, $guia) {
            DB::table('ediciones_guias')->insertOrIgnore([
                'modulo' => $modulo, 'pagina' => $pagina, 'version' => 0, 'contenido' => '{}',
                'user_id' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $actual = DB::table('ediciones_guias')->where('modulo', $modulo)->where('pagina', $pagina)->lockForUpdate()->first();
            abort_unless($actual && (int) $actual->version === (int) $datos['version'], 409, 'Otra persona guardó cambios en esta página. Copiá tu texto antes de recargar.');
            if (! empty($datos['prompts'])) {
                $originales = $guia->originales();
                foreach ($datos['prompts'] as $prompt) {
                    $original = $originales[$prompt['clave']];
                    $clave = $guia->claveGuardada($prompt['clave']);
                    DB::table('prompts_sitio_web')->insertOrIgnore([
                        'clave' => $clave, 'titulo' => $original['titulo'], 'descripcion' => $original['descripcion'],
                        'texto' => $original['texto'], 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('prompts_sitio_web')->where('clave', $clave)->lockForUpdate()->first();
                }
            }
            $actuales = $guia->actuales();
            $anteriores = [];
            foreach ($datos['prompts'] ?? [] as $prompt) {
                $existente = $actuales[$prompt['clave']] ?? null;
                abort_unless($existente && hash_equals(EditorGuias::firmaPrompt($existente), $prompt['firma']), 409, 'Otra persona modificó un prompt de esta página. Copiá tu texto antes de recargar.');
                $anteriores[$prompt['clave']] = array_intersect_key($existente, array_flip(['titulo', 'descripcion', 'texto']));
                PromptSitioWeb::updateOrCreate(['clave' => $guia->claveGuardada($prompt['clave'])], [
                    'titulo' => $prompt['titulo'], 'descripcion' => $prompt['descripcion'],
                    'texto' => str_replace("\r\n", "\n", $prompt['texto']),
                ]);
            }
            $version = (int) $actual->version + 1;
            DB::table('ediciones_guias')->where('id', $actual->id)->update([
                'contenido' => $contenido, 'version' => $version, 'user_id' => $request->user()->id, 'updated_at' => now(),
            ]);
            DB::table('historial_ediciones_guias')->insert([
                'modulo' => $modulo, 'pagina' => $pagina,
                'contenido' => json_encode(['antes' => json_decode($actual->contenido, true), 'prompts_anteriores' => $anteriores, 'despues' => json_decode($contenido, true)], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'version' => $version,
                'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $version;
        });

        return response()->json(['version' => $version, 'contenido' => json_decode($contenido, true)]);
    }

    public function asignar(Request $request, User $usuario): RedirectResponse
    {
        abort_unless(EditorGuias::disponible(), 503, 'Falta instalar las tablas del editor de guías.');
        abort_unless($usuario->rol === User::ROL_DOCENTE, 422, 'La asignación es para cuentas de profesor.');
        $datos = $request->validate([
            'modulos' => ['nullable', 'array'],
            'modulos.*' => ['required', 'distinct', Rule::in(array_keys(EditorGuias::MODULOS))],
        ]);
        DB::transaction(function () use ($datos, $usuario) {
            DB::table('docente_guias')->where('user_id', $usuario->id)->delete();
            foreach ($datos['modulos'] ?? [] as $modulo) {
                DB::table('docente_guias')->insert(['user_id' => $usuario->id, 'modulo' => $modulo, 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('aviso', 'Materias habilitadas actualizadas.');
    }
}
