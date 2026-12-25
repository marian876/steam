<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Edumeg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function mostrar()
    {
        return view('auth.ingresar');
    }

    public function ingresar(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $correo = strtolower($datos['email']);
        $recordar = $request->boolean('recordarme');

        if (! Auth::attempt(['email' => $correo, 'password' => $datos['password']], $recordar)) {
            // No es la contraseña de este sitio: puede ser la de su cuenta de EduMeg.
            $usuario = Edumeg::usuario($correo, $datos['password'], $request->ip());

            if ($usuario === null) {
                throw ValidationException::withMessages([
                    'email' => 'El correo o la contraseña no coinciden.',
                ]);
            }

            Auth::login($usuario, $recordar);
        }

        $request->session()->regenerate();

        // Después de iniciar sesión se vuelve al inicio para elegir a dónde ir.
        return redirect('/');
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/formato');
    }
}
