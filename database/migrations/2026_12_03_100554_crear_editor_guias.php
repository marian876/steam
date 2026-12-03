<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('docente_guias')) {
            Schema::create('docente_guias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('modulo', 80);
                $table->timestamps();
                $table->unique(['user_id', 'modulo']);
            });
        }

        if (! Schema::hasTable('ediciones_guias')) {
            Schema::create('ediciones_guias', function (Blueprint $table) {
                $table->id();
                $table->string('modulo', 80);
                $table->string('pagina', 100);
                $table->longText('contenido');
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->unique(['modulo', 'pagina']);
            });
        }

        if (! Schema::hasTable('historial_ediciones_guias')) {
            Schema::create('historial_ediciones_guias', function (Blueprint $table) {
                $table->id();
                $table->string('modulo', 80);
                $table->string('pagina', 100);
                $table->longText('contenido');
                $table->unsignedInteger('version');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->index(['modulo', 'pagina']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Se conservan las asignaciones y el contenido creado por docentes.
    }
};
