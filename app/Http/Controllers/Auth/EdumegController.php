<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Edumeg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Ingreso de alumnos con su cuenta de EduMeg. */
class EdumegController extends Controller
{
    private const ESTADO = 'edumeg_estado';

    public function ir(Request $request)
    {
        abort_unless(Edumeg::activo(), 404);

        $estado = bin2hex(random_bytes(32));
        $request->session()->put(self::ESTADO, $estado);

        return redirect()->away(Edumeg::urlDeAcceso($estado));
    }

    public function volver(Request $request)
    {
        abort_unless(Edumeg::activo(), 404);

        // El estado vale una sola vez y solo en el navegador que empezó el ingreso.
        $esperado = $request->session()->pull(self::ESTADO);
        $estado = $request->query('state');
        $codigo = $request->query('code');

        if (! is_string($esperado) || ! is_string($estado) || ! is_string($codigo) || ! hash_equals($esperado, $estado)) {
            return $this->rechazar('El ingreso venció. Intentá de nuevo.');
        }

        $alumno = Edumeg::canjear($codigo, $estado);

        if ($alumno === null) {
            return $this->rechazar('No se pudo ingresar con EduMeg. Intentá de nuevo.');
        }

        $usuario = User::where('email', $alumno['email'])->first();

        // El pase identifica alumnos: una cuenta con más permisos entra solo con su contraseña de acá.
        if ($usuario !== null && ! $usuario->esAlumno()) {
            return $this->rechazar('Las cuentas de profesores y administradores ingresan con su correo y contraseña de este sitio.');
        }

        if ($usuario !== null && $usuario->activo === false) {
            return $this->rechazar('La cuenta está desactivada.');
        }

        if ($usuario === null) {
            $curso = User::cursoSegunEdumeg($alumno['courseName']);

            if ($curso === null || User::rolSegunCorreo($alumno['email']) === null) {
                return $this->rechazar('Formato Steam es para alumnos de 2.º y 3.º BATAN con correo del colegio.');
            }

            $usuario = User::create([
                'name' => $alumno['nombre'],
                'apellido' => $alumno['apellido'],
                'email' => $alumno['email'],
                'rol' => User::ROL_ALUMNO,
                'curso' => $curso,
                'password' => Str::random(40), // no se usa: esta cuenta entra con EduMeg
            ]);
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect('/');
    }

    private function rechazar(string $mensaje)
    {
        return redirect('/ingresar')->withErrors(['email' => $mensaje]);
    }
}
