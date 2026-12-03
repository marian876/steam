<?php

namespace App\Support;

class EtapasCalendario
{
    /** @return array<string, list<string>> */
    public static function opciones(): array
    {
        $guias = [
            'Formato STEAM' => 'formato-steam',
            'Contabilidad' => 'contabilidad',
            'Marketing' => 'marketing',
            'Business Administration' => 'business-administration',
            'Economics' => 'economics',
            'Defensa oral' => 'defensa-oral',
            'Sitio web' => 'sitio-web',
            'Sitio web · BATAN' => 'sitio-web-batan',
        ];

        $materias = ['General' => ['Macro final', 'Presentación final']];
        foreach ($guias as $materia => $archivo) {
            $html = file_get_contents(resource_path('site/'.$archivo.'.html'));
            preg_match_all('/<section\b([^>]*)>(.*?)<\/section>/si', $html, $secciones, PREG_SET_ORDER);
            $etapas = [];
            foreach ($secciones as $seccion) {
                $atributos = $seccion[1];
                if (! preg_match('/\bclass="[^"]*\bpantalla\b/', $atributos) || preg_match('/\bid="inicio"/', $atributos)) {
                    continue;
                }
                if (preg_match('/\bdata-titulo="([^"]+)"/', $atributos, $titulo) || preg_match('/<h2\b[^>]*>(.*?)<\/h2>/si', $seccion[2], $titulo)) {
                    $texto = trim(html_entity_decode(strip_tags($titulo[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($texto !== '' && mb_strlen($texto) <= 180) {
                        $etapas[] = $texto;
                    }
                }
            }
            if ($materia === 'Marketing') {
                $etapas = array_merge(array_column(MarketingSteam::etapas(), 'titulo'), $etapas);
            }
            $materias[$materia] = array_values(array_unique($etapas));
        }

        return $materias;
    }
}
