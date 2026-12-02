<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['grupo_id', 'empresa', 'descripcion', 'sitio_web', 'ciencap', 'logros', 'activo'])]
class Proyecto extends Model
{
    protected $table = 'proyectos';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'ciencap' => 'boolean',
        ];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(ProyectoArchivo::class)->orderBy('nombre_original');
    }

    public function integrantes(): HasMany
    {
        return $this->hasMany(ProyectoIntegrante::class)->orderBy('orden');
    }

    /** Carpeta pública del proyecto: ejemplos/proyectos/{id}. */
    public function carpeta(): string
    {
        return base_path('ejemplos/proyectos/'.$this->id);
    }

    public function urlCarpeta(): string
    {
        return '/ejemplos/proyectos/'.$this->id;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? $this->urlCarpeta().'/'.rawurlencode($this->logo) : null;
    }

    public function presentacionUrl(): ?string
    {
        return $this->presentacion ? $this->urlCarpeta().'/'.rawurlencode($this->presentacion) : null;
    }

    /** Devuelve la presentación cargada (campo propio o primer .ppt/.pptx en archivos). */
    public function presentacionMostrar(): ?array
    {
        if ($url = $this->presentacionUrl()) {
            return [
                'url' => $url,
                'nombre' => $this->presentacion_nombre ?: 'Presentación',
                'archivo_id' => null,
            ];
        }

        $archivo = $this->archivos->first(fn (ProyectoArchivo $a) => $this->esArchivoPresentacion($a));

        return $archivo ? [
            'url' => $archivo->url(),
            'nombre' => $archivo->nombre_original,
            'archivo_id' => $archivo->id,
        ] : null;
    }

    /** Devuelve el archivo principal de documentación (prioriza PDF y excluye presentaciones .ppt/.pptx). */
    public function documentacionArchivo(): ?ProyectoArchivo
    {
        $noPresentaciones = $this->archivos->reject(fn (ProyectoArchivo $a) => $this->esArchivoPresentacion($a));

        return $noPresentaciones->first(fn (ProyectoArchivo $a) => strtolower(pathinfo($a->nombre_original, PATHINFO_EXTENSION)) === 'pdf')
            ?? $noPresentaciones->first();
    }

    private function esArchivoPresentacion(ProyectoArchivo $archivo): bool
    {
        return in_array(strtolower(pathinfo($archivo->nombre_original, PATHINFO_EXTENSION)), ['ppt', 'pptx'], true);
    }

    /** Un proyecto de un grupo inactivo es de solo lectura. */
    public function soloLectura(): bool
    {
        return $this->grupo && ! $this->grupo->activo;
    }

    /** Iniciales de la empresa, para cuando no hay logo. */
    public function iniciales(): string
    {
        return collect(preg_split('/\s+/', trim($this->empresa)))->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
