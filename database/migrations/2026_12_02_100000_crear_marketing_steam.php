<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing · STEAM 3° BATAN: etapas en las tareas, entregas físicas con fotos,
 * encuesta en dos pasos, plantillas por etapa y P2P escaneado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aula_tareas', function (Blueprint $table) {
            if (! Schema::hasColumn('aula_tareas', 'etapa')) {
                $table->string('etapa', 20)->nullable()->index();
            }
            if (! Schema::hasColumn('aula_tareas', 'tipo')) {
                $table->string('tipo', 20)->default('archivo');
            }
            if (! Schema::hasColumn('aula_tareas', 'fecha_a_confirmar')) {
                $table->boolean('fecha_a_confirmar')->default(false);
            }
            if (! Schema::hasColumn('aula_tareas', 'cuestionario_aprobado_en')) {
                $table->dateTime('cuestionario_aprobado_en')->nullable();
            }
            if (! Schema::hasColumn('aula_tareas', 'cuestionario_aprobado_por')) {
                $table->unsignedBigInteger('cuestionario_aprobado_por')->nullable();
            }
        });

        Schema::table('aula_entregas', function (Blueprint $table) {
            if (! Schema::hasColumn('aula_entregas', 'paso')) {
                $table->string('paso', 20)->nullable();
            }
            if (! Schema::hasColumn('aula_entregas', 'mejoras_aplicadas')) {
                $table->text('mejoras_aplicadas')->nullable();
            }
        });

        if (! Schema::hasTable('aula_entrega_archivos')) {
            Schema::create('aula_entrega_archivos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('entrega_id')->constrained('aula_entregas');
                $table->string('archivo');
                $table->string('nombre_original');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('archivos_modulos') && ! Schema::hasColumn('archivos_modulos', 'etapa')) {
            Schema::table('archivos_modulos', fn (Blueprint $table) => $table->string('etapa', 20)->nullable());
        }

        if (! Schema::hasTable('p2p_escaneos')) {
            Schema::create('p2p_escaneos', function (Blueprint $table) {
                $table->id();
                $table->string('curso', 40);
                $table->unsignedTinyInteger('instancia');
                $table->date('fecha')->nullable();
                $table->string('archivo');
                $table->string('nombre_original');
                $table->foreignId('subido_por')->constrained('users');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('p2p_evaluaciones')) {
            Schema::create('p2p_evaluaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('escaneo_id')->nullable()->constrained('p2p_escaneos');
                $table->unsignedSmallInteger('pagina')->nullable();
                $table->unsignedTinyInteger('instancia');
                $table->date('fecha')->nullable();
                $table->foreignId('grupo_evaluado_id')->constrained('grupos');
                $table->foreignId('grupo_evaluador_id')->nullable()->constrained('grupos');
                $table->text('etapa_actual')->nullable();
                $table->text('funciona_1')->nullable();
                $table->text('funciona_2')->nullable();
                $table->text('faltantes')->nullable();
                $table->string('faltante_otro', 255)->nullable();
                $table->string('gondola', 20)->nullable();
                $table->text('gondola_porque')->nullable();
                $table->text('recomendacion')->nullable();
                $table->unsignedTinyInteger('estrellas')->nullable();
                $table->unsignedTinyInteger('firmas')->nullable();
                $table->boolean('confirmada')->default(false);
                $table->foreignId('cargado_por')->constrained('users');
                $table->timestamps();
                $table->index(['grupo_evaluado_id', 'instancia']);
            });
        }
    }

    public function down(): void
    {
        // Se conservan las entregas, fotos y evaluaciones P2P cargadas.
    }
};
