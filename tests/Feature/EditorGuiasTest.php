<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EditorGuias;
use App\Support\PromptsSitioWeb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EditorGuiasTest extends TestCase
{
    use RefreshDatabase;

    private function profesorAsignado(string $materia = 'contabilidad'): User
    {
        $profesor = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => true]);
        DB::table('docente_guias')->insert(['user_id' => $profesor->id, 'modulo' => $materia]);

        return $profesor;
    }

    private function contenido(int $version = 0): array
    {
        return [
            'version' => $version,
            'ediciones' => [[
                'indice' => 0, 'origen' => 'Título anterior', 'etiqueta' => 'H2',
                'html' => 'Título <strong>nuevo</strong>', 'eliminado' => false,
            ]],
            'agregados' => [['tipo' => 'p', 'html' => 'Un párrafo nuevo', 'ancla' => null, 'origen' => null, 'etiqueta' => null]],
            'prompts' => [],
        ];
    }

    public function test_solo_administrador_asigna_materias_a_profesores(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);
        $profesor = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => true]);
        $otroDocente = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => true]);

        $this->actingAs($otroDocente)->put('/panel/usuarios/'.$profesor->id.'/guias', ['modulos' => ['marketing']])->assertForbidden();
        $this->actingAs($admin)->get('/panel/usuarios/'.$profesor->id.'/editar')->assertOk()->assertSee('Materias que puede editar')->assertSee('Business Administration');
        $this->actingAs($admin)->put('/panel/usuarios/'.$profesor->id.'/guias', ['modulos' => ['marketing', 'contabilidad']])->assertRedirect();
        $this->assertDatabaseHas('docente_guias', ['user_id' => $profesor->id, 'modulo' => 'marketing']);
        $this->assertDatabaseHas('docente_guias', ['user_id' => $profesor->id, 'modulo' => 'contabilidad']);
        $this->actingAs($admin)->put('/panel/usuarios/'.$profesor->id.'/guias', ['modulos' => ['desconocida']])->assertSessionHasErrors('modulos.0');
        $this->assertDatabaseCount('docente_guias', 2);
        $this->actingAs($admin)->put('/panel/usuarios/'.$profesor->id.'/guias', [])->assertRedirect();
        $this->assertDatabaseCount('docente_guias', 0);
    }

    public function test_edicion_exige_cuenta_activa_y_asignacion_de_la_materia(): void
    {
        $asignado = $this->profesorAsignado();
        $noAsignado = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => true]);
        $alumno = User::factory()->create(['rol' => User::ROL_ALUMNO, 'activo' => true]);
        $inactivo = User::factory()->create(['rol' => User::ROL_DOCENTE, 'activo' => false]);
        DB::table('docente_guias')->insert(['user_id' => $inactivo->id, 'modulo' => 'contabilidad']);
        $url = '/panel/editor-guias/contabilidad/inversion';

        $this->putJson($url, $this->contenido())->assertUnauthorized();
        $this->actingAs($alumno)->putJson($url, $this->contenido())->assertForbidden();
        $this->actingAs($noAsignado)->putJson($url, $this->contenido())->assertForbidden();
        $this->actingAs($inactivo)->putJson($url, $this->contenido())->assertForbidden();
        $this->actingAs($asignado)->putJson('/panel/editor-guias/marketing/inversion', $this->contenido())->assertForbidden();
        $this->actingAs($asignado)->putJson('/panel/editor-guias/contabilidad/no-existe', $this->contenido())->assertNotFound();
        $this->assertDatabaseCount('ediciones_guias', 0);
    }

    public function test_docente_guarda_bloques_publicos_y_conserva_historial(): void
    {
        $profesor = $this->profesorAsignado();

        $this->actingAs($profesor)->putJson('/panel/editor-guias/contabilidad/inversion', $this->contenido())
            ->assertOk()->assertJsonPath('version', 1);
        $fila = DB::table('ediciones_guias')->where('modulo', 'contabilidad')->where('pagina', 'inversion')->first();
        $this->assertSame('Título <strong>nuevo</strong>', json_decode($fila->contenido, true)['ediciones'][0]['html']);
        $this->assertDatabaseCount('historial_ediciones_guias', 1);
        auth()->logout();
        $this->get('/contabilidad')->assertOk()->assertSee('/_aux/editor-guias.js', false)->assertSee('Título', false);
        $this->get('/marketing')->assertDontSee('Título anterior', false);
    }

    public function test_no_se_sobrescriben_ediciones_con_una_version_anterior(): void
    {
        $profesor = $this->profesorAsignado();
        $url = '/panel/editor-guias/contabilidad/inversion';
        $this->actingAs($profesor)->putJson($url, $this->contenido())->assertOk();
        $modificado = $this->contenido();
        $modificado['ediciones'][0]['html'] = 'Cambio atrasado';

        $this->actingAs($profesor)->putJson($url, $modificado)->assertStatus(409);
        $this->assertDatabaseCount('historial_ediciones_guias', 1);
        $fila = DB::table('ediciones_guias')->where('pagina', 'inversion')->first();
        $this->assertSame('Título <strong>nuevo</strong>', json_decode($fila->contenido, true)['ediciones'][0]['html']);
    }

    public function test_el_editor_solo_admite_html_seguro(): void
    {
        $profesor = $this->profesorAsignado();
        $datos = $this->contenido();
        $datos['ediciones'][0]['html'] = '<strong onclick="alert(1)">Hola</strong><img src=x onerror="alert(1)"><script>alert(1)</script><a href="javascript:alert(1)">enlace</a>';
        $datos['agregados'][0]['html'] = '<a href="https://example.com" onclick="alert(1)">fuente</a>';

        $this->actingAs($profesor)->putJson('/panel/editor-guias/contabilidad/inversion', $datos)->assertOk();
        $contenido = json_decode(DB::table('ediciones_guias')->value('contenido'), true);
        $this->assertSame('<strong>Hola</strong>enlace', $contenido['ediciones'][0]['html']);
        $this->assertStringContainsString('href="https://example.com"', $contenido['agregados'][0]['html']);
        $this->assertStringNotContainsString('onclick', $contenido['agregados'][0]['html']);
    }

    public function test_el_prompt_se_edita_en_su_pagina_y_el_panel_ve_el_mismo_cambio(): void
    {
        $profesor = $this->profesorAsignado('marketing');
        $original = PromptsSitioWeb::de('marketing')->actuales()['marca-1'];
        $datos = $this->contenido();
        $datos['ediciones'] = [];
        $datos['agregados'] = [];
        $datos['prompts'] = [[
            'clave' => 'marca-1', 'firma' => EditorGuias::firmaPrompt($original),
            'titulo' => 'Nuevo título IA', 'descripcion' => 'Nueva descripción', 'texto' => 'Revisá nuestro logo.',
        ]];

        $this->actingAs($profesor)->putJson('/panel/editor-guias/marketing/marca', $datos)->assertOk();
        $this->get('/marketing')->assertSee('Nuevo título IA')->assertSee('Revisá nuestro logo.');
        $this->get('/panel/marketing/prompts/marca-1')->assertOk()->assertSee('Nuevo título IA');
        $this->actingAs($profesor)->putJson('/panel/editor-guias/marketing/marca', array_merge($datos, ['version' => 1]))->assertStatus(409);
        $this->assertDatabaseCount('historial_ediciones_guias', 1);
    }

    public function test_no_permite_modificar_un_prompt_de_otra_pagina(): void
    {
        $profesor = $this->profesorAsignado('marketing');
        $original = PromptsSitioWeb::de('marketing')->actuales()['marca-1'];
        $datos = $this->contenido();
        $datos['prompts'] = [[
            'clave' => 'marca-1', 'firma' => EditorGuias::firmaPrompt($original),
            'titulo' => 'Título', 'descripcion' => 'Descripción', 'texto' => 'Texto',
        ]];

        $this->actingAs($profesor)->putJson('/panel/editor-guias/marketing/producto', $datos)->assertUnprocessable();
        $this->assertDatabaseCount('ediciones_guias', 0);
    }

    public function test_permisos_de_materia_tambien_protegen_el_panel_anterior(): void
    {
        $profesor = $this->profesorAsignado('contabilidad');

        $this->actingAs($profesor)->get('/panel/modulos/marketing')->assertForbidden();
        $this->actingAs($profesor)->put('/panel/marketing/prompts/marca-1', [
            'titulo' => 'Otro título', 'descripcion' => 'Descripción', 'texto' => 'Texto',
        ])->assertForbidden();
        $this->actingAs($profesor)->get('/panel/modulos/contabilidad')->assertOk();
    }

    public function test_cambiar_el_rol_de_un_profesor_revoca_sus_materias(): void
    {
        $admin = User::factory()->create(['rol' => User::ROL_ADMIN, 'activo' => true]);
        $profesor = $this->profesorAsignado('contabilidad');

        $this->actingAs($admin)->put('/panel/usuarios/'.$profesor->id.'/rol', ['rol' => User::ROL_ALUMNO])->assertRedirect();
        $this->assertDatabaseMissing('docente_guias', ['user_id' => $profesor->id, 'modulo' => 'contabilidad']);
    }

    public function test_los_titulos_de_pagina_no_se_pueden_borrar(): void
    {
        $profesor = $this->profesorAsignado();
        $datos = $this->contenido();
        $datos['ediciones'][0]['eliminado'] = true;

        $this->actingAs($profesor)->putJson('/panel/editor-guias/contabilidad/inversion', $datos)->assertUnprocessable();
        $this->assertDatabaseCount('ediciones_guias', 0);
    }

    public function test_alumno_no_recibe_token_de_edicion_y_las_guias_siguen_visibles_sin_las_tablas_nuevas(): void
    {
        $alumno = User::factory()->create(['rol' => User::ROL_ALUMNO, 'activo' => true]);
        $this->actingAs($alumno)->get('/contabilidad')->assertOk()->assertSee('"puedeEditar":false', false)->assertSee('"csrf":null', false);
        Schema::drop('docente_guias');

        $this->actingAs($alumno)->get('/contabilidad')->assertOk()->assertSee('"habilitado":false', false);
    }
}
