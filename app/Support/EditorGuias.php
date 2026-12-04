<?php

namespace App\Support;

use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EditorGuias
{
    public const MODULOS = [
        'contabilidad' => 'Contabilidad',
        'marketing' => 'Marketing',
        'business-administration' => 'Business Administration',
        'economics' => 'Economics',
    ];

    public static function disponible(): bool
    {
        return Schema::hasTable('docente_guias') && Schema::hasTable('ediciones_guias') && Schema::hasTable('historial_ediciones_guias');
    }

    public static function puedeEditar(?User $user, string $modulo): bool
    {
        if (! $user || $user->activo === false || ! $user->esDocente() || ! isset(self::MODULOS[$modulo]) || ! self::disponible()) {
            return false;
        }
        if ($user->rol === User::ROL_ADMIN || $user->rol === User::ROL_COORDINADOR) {
            return true;
        }

        return DB::table('docente_guias')->where('user_id', $user->id)->where('modulo', $modulo)->exists();
    }

    /** @return list<string> */
    public static function paginas(string $modulo): array
    {
        if (! isset(self::MODULOS[$modulo])) {
            return [];
        }

        $paginas = [];
        foreach (self::archivos($modulo) as $archivo) {
            $html = file_get_contents($archivo);
            preg_match_all('/<section\b(?=[^>]*\bclass="[^"]*\bpantalla\b)(?=[^>]*\bid="([^"]+)")[^>]*>/i', $html, $matches);
            array_push($paginas, ...$matches[1]);
        }

        return $paginas;
    }

    /** @return list<string> */
    public static function promptsPagina(string $modulo, string $pagina): array
    {
        if (! in_array($pagina, self::paginas($modulo), true)) {
            return [];
        }
        foreach (self::archivos($modulo) as $archivo) {
            $html = file_get_contents($archivo);
            $patron = '/<section\b(?=[^>]*\bid="'.preg_quote($pagina, '/').'"[^>]*>).*?<\/section>/s';
            if (preg_match($patron, $html, $seccion)) {
                preg_match_all('/<pre\b[^>]*\bdata-prompt="([^"]+)"/i', $seccion[0], $prompts);

                return $prompts[1];
            }
        }

        return [];
    }

    /** @return list<string> */
    private static function archivos(string $modulo): array
    {
        $archivos = [resource_path('site/'.$modulo.'.html')];
        if ($modulo === 'contabilidad') {
            $archivos[] = resource_path('site/crear-planilla.html');
        }

        return $archivos;
    }

    /** @return array<string, array{version: int, contenido: array}> */
    public static function contenidos(string $modulo): array
    {
        if (! self::disponible()) {
            return [];
        }

        return DB::table('ediciones_guias')->where('modulo', $modulo)->get()
            ->mapWithKeys(fn ($row) => [$row->pagina => [
                'version' => $row->version,
                'contenido' => json_decode($row->contenido, true) ?: ['ediciones' => [], 'agregados' => []],
            ]])->all();
    }

    public static function firmaPrompt(array $prompt): string
    {
        return hash('sha256', json_encode([
            'titulo' => $prompt['titulo'],
            'descripcion' => $prompt['descripcion'],
            'texto' => $prompt['texto'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** Permite formato básico sin código, estilos ni atributos ejecutables. */
    public static function limpiarHtml(string $html): string
    {
        $documento = new DOMDocument('1.0', 'UTF-8');
        $previo = libxml_use_internal_errors(true);
        $documento->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="editor-raiz">'.$html.'</div></body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previo);
        $raiz = $documento->getElementById('editor-raiz');
        if (! $raiz) {
            return '';
        }

        $resultado = '';
        foreach ($raiz->childNodes as $nodo) {
            $resultado .= self::limpiarNodo($nodo);
        }

        return $resultado;
    }

    private static function limpiarNodo(DOMNode $nodo): string
    {
        if ($nodo->nodeType === XML_TEXT_NODE) {
            return e($nodo->nodeValue);
        }
        if (! $nodo instanceof DOMElement) {
            return '';
        }
        $etiqueta = strtolower($nodo->tagName);
        if (in_array($etiqueta, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button'], true)) {
            return '';
        }
        $contenido = '';
        foreach ($nodo->childNodes as $hijo) {
            $contenido .= self::limpiarNodo($hijo);
        }
        if (! in_array($etiqueta, ['strong', 'b', 'em', 'i', 'u', 'br', 'p', 'div', 'span', 'ul', 'ol', 'li', 'h3', 'h4', 'code', 'a'], true)) {
            return $contenido;
        }
        if ($etiqueta === 'br') {
            return '<br>';
        }
        $atributos = '';
        if ($etiqueta === 'a') {
            $href = trim($nodo->getAttribute('href'));
            if (str_contains($href, '\\') || ! preg_match('~^(https?://|/(?!/)|#)~i', $href)) {
                return $contenido;
            }
            $atributos = ' href="'.e($href).'" rel="noopener noreferrer"';
        }

        return '<'.$etiqueta.$atributos.'>'.$contenido.'</'.$etiqueta.'>';
    }
}
