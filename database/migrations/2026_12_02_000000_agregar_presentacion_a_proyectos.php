<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('proyectos')) {
            return;
        }

        Schema::table('proyectos', function (Blueprint $table) {
            if (! Schema::hasColumn('proyectos', 'presentacion')) {
                $table->string('presentacion')->nullable()->after('logo');
            }
            if (! Schema::hasColumn('proyectos', 'presentacion_nombre')) {
                $table->string('presentacion_nombre')->nullable()->after('presentacion');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('proyectos')) {
            return;
        }

        Schema::table('proyectos', function (Blueprint $table) {
            foreach (['presentacion_nombre', 'presentacion'] as $col) {
                if (Schema::hasColumn('proyectos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
