<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PromptsSitioWeb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_modulo_expone_sus_prompts_y_ediciones(): void
    {
        foreach (['contabilidad' => 1, 'marketing' => 10, 'business-administration' => 12, 'economics' => 12] as $pagina => $total) {
            $this->assertCount($total, PromptsSitioWeb::de($pagina)->originales());
        }
        $docente = User::factory()->create(['rol' => User::ROL_DOCENTE]);
        DB::table('docente_guias')->insert(['user_id' => $docente->id, 'modulo' => 'marketing']);
        $guia = PromptsSitioWeb::de('marketing');
        $clave = array_key_first($guia->originales());
        $this->actingAs($docente)->put('/panel/marketing/prompts/'.$clave, ['titulo' => 'Título editado', 'descripcion' => 'Descripción editada', 'texto' => 'Prompt editado por docente'])->assertRedirect('/panel/modulos/marketing');
        $this->get('/marketing')->assertOk()->assertSee('Prompt editado por docente')->assertSee('Título editado');
        $this->get('/economics')->assertDontSee('Prompt editado por docente');
    }

    public function test_archivo_visible_solo_en_modulo_elegido_y_oculto_no_descarga(): void
    {
        Storage::fake('local');
        $docente = User::factory()->create(['rol' => User::ROL_DOCENTE]);
        DB::table('docente_guias')->insert(['user_id' => $docente->id, 'modulo' => 'marketing']);
        $alumno = User::factory()->create(['rol' => User::ROL_ALUMNO]);
        $datos = ['titulo' => 'Plantilla nueva', 'archivo' => UploadedFile::fake()->create('modelo.pdf', 10, 'application/pdf')];
        $this->actingAs($alumno)->post('/panel/modulos/marketing/archivos', $datos)->assertForbidden();
        $this->actingAs($docente)->post('/panel/modulos/marketing/archivos', $datos)->assertRedirect();
        $id = DB::table('archivos_modulos')->value('id');
        $this->get('/marketing')->assertSee('Plantilla nueva');
        $this->get('/economics')->assertDontSee('Plantilla nueva');
        $this->get('/materiales/'.$id)->assertOk();
        $this->actingAs($docente)->put('/panel/modulos/marketing/archivos/'.$id)->assertRedirect();
        $this->get('/materiales/'.$id)->assertNotFound();
        $this->get('/marketing')->assertDontSee('Plantilla nueva');
    }

    public function test_marketing_ubica_las_descargas_en_su_etapa_y_respeta_archivos_ocultos(): void
    {
        Storage::fake('local');
        $docente = User::factory()->create(['rol' => User::ROL_DOCENTE]);
        $ruta = 'materiales-modulos/marketing/Stage1_Segmentation_Template.docx';
        Storage::disk('local')->put($ruta, 'plantilla');

        $respuesta = $this->get('/marketing')->assertOk();
        $html = $respuesta->getContent();
        $this->assertMatchesRegularExpression('/id="segmentacion".*?Stage1_Segmentation_Template\.docx.*?<\/section>/s', $html);
        $this->get('/materiales/marketing/Stage1_Segmentation_Template.docx')->assertOk();
        $this->get('/materiales/marketing/archivo-ajeno.pdf')->assertNotFound();

        DB::table('archivos_modulos')->insert([
            'modulo' => 'marketing', 'etapa' => 'mkt-1', 'titulo' => 'Plantilla de segmentación',
            'archivo' => $ruta, 'nombre_original' => basename($ruta), 'activo' => false, 'user_id' => $docente->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/marketing')->assertDontSee('Stage1_Segmentation_Template.docx');
        $this->get('/materiales/marketing/Stage1_Segmentation_Template.docx')->assertNotFound();
    }

    public function test_marketing_ordena_el_manual_y_el_empaque_antes_de_la_investigacion(): void
    {
        $html = $this->get('/marketing')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'id="empaque"'), strpos($html, 'id="manual"'));
        $this->assertLessThan(strpos($html, 'id="investigacion"'), strpos($html, 'id="empaque"'));
        $this->assertStringContainsString('esperen su aprobación antes de distribuirlo', $html);
    }
}
