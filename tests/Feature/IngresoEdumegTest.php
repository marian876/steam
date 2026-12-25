<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IngresoEdumegTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'ana@alumnos.sil.edu.py';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.edumeg.clave' => str_repeat('ab', 32), 'services.edumeg.url' => 'https://edumeg.test']);
        Http::preventStrayRequests();
    }

    private function edumegResponde(array $alumno = [], int $estado = 200, string $error = ''): void
    {
        Http::fake(['edumeg.test/*' => Http::response($estado === 200
            ? ['ok' => true, 'student' => $alumno + ['id' => 7, 'email' => self::CORREO, 'name' => 'Pérez Gómez, Ana', 'courseId' => 3, 'courseName' => '2A BATAN']]
            : ['ok' => false, 'error' => $error], $estado)]);
    }

    private function ingresar(string $correo = self::CORREO, string $contrasena = 'la-de-edumeg')
    {
        return $this->from('/ingresar')->post('/ingresar', ['email' => $correo, 'password' => $contrasena]);
    }

    public function test_el_formulario_es_el_de_siempre(): void
    {
        $this->get('/ingresar')->assertOk()->assertDontSee('EduMeg');
        $this->get('/ingresar/edumeg')->assertNotFound();
    }

    public function test_un_alumno_con_cuenta_entra_a_la_misma_con_su_contrasena_de_edumeg(): void
    {
        $alumno = User::factory()->create(['email' => self::CORREO, 'rol' => User::ROL_ALUMNO, 'curso' => '3ro BATAN C']);
        $this->edumegResponde();
        $this->ingresar('Ana@alumnos.sil.edu.py')->assertRedirect('/');
        $this->assertAuthenticatedAs($alumno);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('3ro BATAN C', $alumno->fresh()->curso);
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-EduMeg-Site-Key', str_repeat('ab', 32))
            && $r->url() === 'https://edumeg.test/public/sitio_api.php?sitio=steam&action=login'
            && $r['email'] === self::CORREO && $r['password'] === 'la-de-edumeg' && $r['ip'] === '127.0.0.1');
    }

    public function test_un_alumno_nuevo_queda_registrado_en_su_curso(): void
    {
        $this->edumegResponde();
        $this->ingresar()->assertRedirect('/');
        $usuario = User::sole();
        $this->assertAuthenticatedAs($usuario);
        $this->assertSame(['Ana', 'Pérez Gómez', 'alumno', '2do BATAN A'], [$usuario->name, $usuario->apellido, $usuario->rol, $usuario->curso]);
    }

    #[DataProvider('alumnosSinLugar')]
    public function test_no_crea_cuentas_de_otros_cursos_ni_correos(array $alumno): void
    {
        $this->edumegResponde($alumno);
        $this->ingresar($alumno['email'] ?? self::CORREO)->assertRedirect('/ingresar')->assertSessionHasErrors('email');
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

    #[DataProvider('rolesConPermisos')]
    public function test_las_cuentas_con_mas_permisos_no_consultan_a_edumeg(string $rol): void
    {
        User::factory()->create(['email' => self::CORREO, 'rol' => $rol]);
        $this->edumegResponde();
        $this->ingresar()->assertRedirect('/ingresar')->assertSessionHasErrors('email');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public static function rolesConPermisos(): array
    {
        return [['admin'], ['coordinador'], ['docente']];
    }

    public function test_la_contrasena_de_este_sitio_sigue_sirviendo_sin_consultar_a_edumeg(): void
    {
        $alumno = User::factory()->create(['email' => self::CORREO, 'rol' => User::ROL_ALUMNO, 'password' => 'la-de-steam']);
        $this->edumegResponde();
        $this->ingresar(contrasena: 'la-de-steam')->assertRedirect('/');
        $this->assertAuthenticatedAs($alumno);
        Http::assertNothingSent();
    }

    public function test_una_contrasena_incorrecta_da_el_mensaje_de_siempre(): void
    {
        $this->edumegResponde(estado: 401);
        $this->ingresar()->assertSessionHasErrors(['email' => 'El correo o la contraseña no coinciden.']);
        $this->assertGuest();
    }

    #[DataProvider('avisos')]
    public function test_muestra_lo_que_avisa_edumeg(int $estado): void
    {
        $this->edumegResponde(estado: $estado, error: 'Aviso para el alumno.');
        $this->ingresar()->assertSessionHasErrors(['email' => 'Aviso para el alumno.']);
        $this->assertGuest();
    }

    public static function avisos(): array
    {
        return ['acceso temporal' => [409], 'demasiados intentos' => [429]];
    }

    public function test_si_edumeg_no_responde_o_esta_apagado_no_ingresa(): void
    {
        Http::fake(fn () => throw new ConnectionException);
        $this->ingresar()->assertSessionHasErrors(['email' => 'El correo o la contraseña no coinciden.']);
        config(['services.edumeg.clave' => null]);
        $this->ingresar()->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
