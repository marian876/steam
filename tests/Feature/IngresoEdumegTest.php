<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IngresoEdumegTest extends TestCase
{
    use RefreshDatabase;

    private string $clave;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clave = str_repeat('ab', 32);
        config(['services.edumeg.clave' => $this->clave, 'services.edumeg.url' => 'https://edumeg.test']);
        Http::preventStrayRequests();
    }

    private function edumegResponde(array $alumno = [], int $estado = 200): void
    {
        Http::fake(['edumeg.test/*' => Http::response($estado === 200
            ? ['ok' => true, 'student' => $alumno + ['id' => 7, 'email' => 'ana@alumnos.sil.edu.py', 'name' => 'Pérez Gómez, Ana', 'courseId' => 3, 'courseName' => '2A BATAN']]
            : ['ok' => false], $estado)]);
    }

    /** Empieza el ingreso y vuelve con el estado que se guardó en la sesión. */
    private function volverDeEdumeg()
    {
        $this->get('/ingresar/edumeg');

        return $this->get('/ingresar/edumeg/volver?'.http_build_query(['state' => session('edumeg_estado'), 'code' => str_repeat('c', 64)]));
    }

    public function test_sin_clave_queda_apagado(): void
    {
        config(['services.edumeg.clave' => null]);
        $this->get('/ingresar')->assertOk()->assertDontSee('EduMeg');
        $this->get('/ingresar/edumeg')->assertNotFound();
        $this->get('/ingresar/edumeg/volver')->assertNotFound();
    }

    public function test_lleva_a_edumeg_con_un_estado_propio(): void
    {
        $this->get('/ingresar')->assertOk()->assertSee('Ingresar con EduMeg');
        $destino = $this->get('/ingresar/edumeg')->headers->get('Location');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', session('edumeg_estado'));
        $this->assertSame('https://edumeg.test/public/sitio_acceso.php?sitio=steam&state='.session('edumeg_estado'), $destino);
    }

    public function test_un_alumno_con_cuenta_conserva_su_cuenta(): void
    {
        $alumno = User::factory()->create(['email' => 'ana@alumnos.sil.edu.py', 'rol' => User::ROL_ALUMNO, 'curso' => '3ro BATAN C']);
        $this->edumegResponde(['email' => 'Ana@alumnos.sil.edu.py']);
        $this->volverDeEdumeg()->assertRedirect('/');
        $this->assertAuthenticatedAs($alumno);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('3ro BATAN C', $alumno->fresh()->curso);
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-EduMeg-Site-Key', $this->clave)
            && $r->url() === 'https://edumeg.test/public/sitio_api.php?sitio=steam&action=redeem' && $r['code'] === str_repeat('c', 64));
    }

    public function test_un_alumno_nuevo_queda_registrado_en_su_curso(): void
    {
        $this->edumegResponde();
        $this->volverDeEdumeg()->assertRedirect('/');
        $usuario = User::sole();
        $this->assertAuthenticatedAs($usuario);
        $this->assertSame(['Ana', 'Pérez Gómez', 'alumno', '2do BATAN A'], [$usuario->name, $usuario->apellido, $usuario->rol, $usuario->curso]);
    }

    #[DataProvider('alumnosSinLugar')]
    public function test_no_crea_cuentas_de_otros_cursos_ni_correos(array $alumno): void
    {
        $this->edumegResponde($alumno);
        $this->volverDeEdumeg()->assertRedirect('/ingresar')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public static function alumnosSinLugar(): array
    {
        return [
            'otro curso' => [['courseName' => '9A']],
            'sección que no existe' => [['courseName' => '2C BATAN']],
            'sin curso' => [['courseId' => null, 'courseName' => null]],
            'correo ajeno al colegio' => [['email' => 'ana@example.com']],
        ];
    }

    #[DataProvider('cuentasQueNoEntran')]
    public function test_no_abre_cuentas_con_mas_permisos_ni_desactivadas(array $datos): void
    {
        User::factory()->create($datos + ['email' => 'ana@alumnos.sil.edu.py']);
        $this->edumegResponde();
        $this->volverDeEdumeg()->assertRedirect('/ingresar')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function cuentasQueNoEntran(): array
    {
        return [
            'administrador' => [['rol' => 'admin']],
            'coordinador' => [['rol' => 'coordinador']],
            'docente' => [['rol' => 'docente']],
            'desactivada' => [['rol' => 'alumno', 'activo' => false]],
        ];
    }

    public function test_rechaza_un_estado_ajeno_y_no_consulta_a_edumeg(): void
    {
        $this->edumegResponde();
        $this->get('/ingresar/edumeg');
        $this->get('/ingresar/edumeg/volver?state='.str_repeat('a', 64).'&code='.str_repeat('c', 64))->assertRedirect('/ingresar')->assertSessionHasErrors('email');
        $this->get('/ingresar/edumeg/volver')->assertRedirect('/ingresar');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_un_codigo_rechazado_no_ingresa(): void
    {
        $this->edumegResponde(estado: 401);
        $this->volverDeEdumeg()->assertRedirect('/ingresar')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_ingreso_con_contrasena_sigue_igual(): void
    {
        $docente = User::factory()->create(['rol' => User::ROL_DOCENTE, 'password' => 'secreta123']);
        $this->post('/ingresar', ['email' => $docente->email, 'password' => 'secreta123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($docente);
    }
}
