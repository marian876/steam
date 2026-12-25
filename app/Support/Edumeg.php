<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Cuentas de EduMeg: los alumnos ingresan acá con ese correo y esa contraseña. Sin clave, queda apagado. */
class Edumeg
{
    private const SITIO = 'steam';

    public static function activo(): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', (string) config('services.edumeg.clave')) === 1;
    }

    /**
     * La cuenta de este sitio del alumno, si el correo y la contraseña son los de EduMeg. La primera vez la crea.
     * Devuelve null si no coinciden o si EduMeg no responde.
     *
     * @throws ValidationException cuando hay algo que el alumno tiene que saber
     */
    public static function usuario(string $correo, string $contrasena, ?string $ip): ?User
    {
        $usuario = User::where('email', $correo)->first();

        // Solo alumnos: una cuenta con más permisos entra únicamente con su contraseña de acá.
        if (! self::activo() || ($usuario !== null && ! $usuario->esAlumno())) {
            return null;
        }

        $alumno = self::comprobar($correo, $contrasena, $ip);

        if ($alumno === null || $usuario !== null) {
            return $alumno === null ? null : $usuario;
        }

        $curso = User::cursoSegunEdumeg($alumno['courseName'] ?? null);

        if ($curso === null || User::rolSegunCorreo($correo) === null) {
            self::avisar('Formato Steam es para alumnos de 2.º y 3.º BATAN con correo del colegio.');
        }

        // EduMeg guarda "Apellidos, Nombres".
        $partes = array_map(trim(...), explode(',', (string) ($alumno['name'] ?? ''), 2));

        return User::create([
            'name' => $partes[1] ?? $partes[0],
            'apellido' => isset($partes[1]) ? $partes[0] : '',
            'email' => $correo,
            'rol' => User::ROL_ALUMNO,
            'curso' => $curso,
            'password' => Str::random(40), // no se usa: esta cuenta entra con la contraseña de EduMeg
        ]);
    }

    private static function comprobar(string $correo, string $contrasena, ?string $ip): ?array
    {
        try {
            $respuesta = Http::asForm()->acceptJson()->timeout(10)
                ->withHeaders(['X-EduMeg-Site-Key' => config('services.edumeg.clave')])
                ->post(rtrim((string) config('services.edumeg.url'), '/').'/public/sitio_api.php?sitio='.self::SITIO.'&action=login',
                    ['email' => $correo, 'password' => $contrasena, 'ip' => (string) $ip]);
        } catch (Throwable $e) {
            Log::warning('EduMeg no respondió: '.$e::class);

            return null;
        }

        // Acceso temporal o demasiados intentos: EduMeg explica qué hacer.
        if (in_array($respuesta->status(), [409, 429], true)) {
            self::avisar((string) $respuesta->json('error'));
        }

        if (! $respuesta->successful()) {
            if ($respuesta->status() !== 401) {
                Log::warning('EduMeg respondió '.$respuesta->status());
            }

            return null;
        }

        $alumno = $respuesta->json('student');

        return is_array($alumno) && strtolower((string) ($alumno['email'] ?? '')) === $correo ? $alumno : null;
    }

    private static function avisar(string $mensaje): never
    {
        throw ValidationException::withMessages(['email' => $mensaje]);
    }
}
