<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrearPlanillaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_guia_se_abre_desde_contabilidad_y_cada_vista_tiene_su_muestra(): void
    {
        $this->get('/contabilidad')->assertOk()->assertSee('href="/contabilidad/crear-planilla"', false);

        $respuesta = $this->get('/contabilidad/crear-planilla')->assertOk();
        $documento = new DOMDocument;
        $erroresPrevios = libxml_use_internal_errors(true);
        $documento->loadHTML($respuesta->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($erroresPrevios);
        $xpath = new DOMXPath($documento);
        $pantallas = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " pantalla ")]');

        $this->assertCount(14, $pantallas);
        foreach ($pantallas as $pantalla) {
            $muestras = $xpath->query('.//iframe', $pantalla);
            $this->assertCount(1, $muestras, $pantalla->getAttribute('id'));
            $ruta = parse_url($muestras->item(0)->getAttribute('src'), PHP_URL_PATH);
            $this->assertStringStartsWith('/_aux/contabilidad-muestras/', $ruta);
            $archivo = base_path(ltrim($ruta, '/'));
            $this->assertFileExists($archivo);
            $this->assertSame('%PDF-', file_get_contents($archivo, false, null, 0, 5));
            $vistas = $xpath->query('.//a[contains(concat(" ", normalize-space(@class), " "), " muestra-previa ")]/img', $pantalla);
            $this->assertCount(1, $vistas, $pantalla->getAttribute('id'));
            $vista = base_path(ltrim($vistas->item(0)->getAttribute('src'), '/'));
            $this->assertFileExists($vista);
        }
        $respuesta->assertSee('C33');
    }

    public function test_un_profesor_asignado_puede_guardar_una_pagina_de_la_guia(): void
    {
        $profesor = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => true]);
        DB::table('docente_guias')->insert(['user_id' => $profesor->id, 'modulo' => 'contabilidad']);
        $datos = [
            'version' => 0,
            'ediciones' => [],
            'agregados' => [['tipo' => 'p', 'html' => 'Indicación de la profesora', 'ancla' => null, 'origen' => null, 'etiqueta' => null]],
            'prompts' => [],
        ];

        $this->actingAs($profesor)->putJson('/panel/editor-guias/contabilidad/planilla-inversion', $datos)
            ->assertOk()->assertJsonPath('version', 1);

        $this->get('/contabilidad/crear-planilla')->assertOk()->assertSee('Indicación de la profesora');
        $this->assertDatabaseHas('ediciones_guias', ['modulo' => 'contabilidad', 'pagina' => 'planilla-inversion']);
    }

    public function test_un_alumno_no_puede_editar_los_pasos_de_la_guia(): void
    {
        $alumno = User::factory()->create(['rol' => User::ROL_ALUMNO, 'activo' => true]);

        $this->actingAs($alumno)->putJson('/panel/editor-guias/contabilidad/planilla-inversion', [
            'version' => 0, 'ediciones' => [], 'agregados' => [], 'prompts' => [],
        ])->assertForbidden();

        $this->assertDatabaseCount('ediciones_guias', 0);
    }
}
