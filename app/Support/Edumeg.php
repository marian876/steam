<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Conexión con EduMeg para que los alumnos ingresen con esa cuenta. Sin clave, queda apagada. */
class Edumeg
{
    private const SITIO = 'steam';

    public static function activo(): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', (string) config('services.edumeg.clave')) === 1;
    }

    public static function urlDeAcceso(string $estado): string
    {
        return self::url('sitio_acceso.php', ['state' => $estado]);
    }

    /**
     * Cambia el código de un solo uso por los datos del alumno.
     *
     * @return array{email: string, nombre: string, apellido: string, courseName: ?string}|null
     */
    public static function canjear(string $codigo, string $estado): ?array
    {
        try {
            $respuesta = Http::asForm()->acceptJson()->timeout(10)
                ->withHeaders(['X-EduMeg-Site-Key' => config('services.edumeg.clave')])
                ->post(self::url('sitio_api.php', ['action' => 'redeem']), ['code' => $codigo, 'state' => $estado]);
        } catch (Throwable $e) {
            Log::warning('EduMeg no respondió: '.$e::class);

            return null;
        }

        $alumno = $respuesta->successful() ? $respuesta->json('student') : null;
        $correo = strtolower(trim((string) ($alumno['email'] ?? '')));

        if ($correo === '') {
            Log::warning('EduMeg rechazó un ingreso: '.$respuesta->status());

            return null;
        }

        // EduMeg guarda "Apellidos, Nombres".
        $partes = array_map(trim(...), explode(',', (string) ($alumno['name'] ?? ''), 2));

        return [
            'email' => $correo,
            'nombre' => $partes[1] ?? $partes[0],
            'apellido' => isset($partes[1]) ? $partes[0] : '',
            'courseName' => $alumno['courseName'] ?? null,
        ];
    }

    private static function url(string $pagina, array $datos): string
    {
        return rtrim((string) config('services.edumeg.url'), '/').'/public/'.$pagina
            .'?'.http_build_query(['sitio' => self::SITIO] + $datos);
    }
}
