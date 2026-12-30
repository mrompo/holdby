<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Solo añade: la versión anterior puede seguir en marcha mientras se despliega esta.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestampsTz();
            $table->unique(['organization_id', 'id'], 'areas_organization_id_id_unique');
        });
        // Empieza por la organización, así que sirve también para listar sus áreas.
        DB::statement('CREATE UNIQUE INDEX areas_name_unique ON areas (organization_id, lower(name))');

        // La organización va en la fila y en las dos claves: no se unen un área y una persona de dos distintas.
        Schema::create('area_person', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('area_id');
            $table->unsignedBigInteger('person_id');
            $table->primary(['area_id', 'person_id']);
            $table->index('person_id');
        });
        DB::statement('ALTER TABLE area_person ADD CONSTRAINT area_person_area_foreign FOREIGN KEY (organization_id, area_id) REFERENCES areas (organization_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE area_person ADD CONSTRAINT area_person_person_foreign FOREIGN KEY (organization_id, person_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');

        Schema::table('people', function (Blueprint $table) {
            $table->timestampTz('deactivated_at')->nullable();
            // Desde cuándo está sin activar quien se volvió a activar. Quien no, desde que se creó.
            $table->timestampTz('reactivated_at')->nullable();
        });
        DB::statement('ALTER TABLE people ADD CONSTRAINT people_deactivated_check CHECK (deactivated_at IS NULL OR (activated_at IS NULL AND password IS NULL AND NOT is_organization_admin))');
    }

    public function down(): void
    {
        // Ni las áreas, ni quién está desactivado o desde cuándo se reactivó, caben en la estructura anterior.
        if (DB::table('areas')->exists() || DB::table('people')->whereNotNull('deactivated_at')->orWhereNotNull('reactivated_at')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perderían las áreas, qué cuentas están desactivadas o cuándo se volvieron a activar. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        Schema::dropIfExists('area_person');
        Schema::dropIfExists('areas');
        DB::statement('ALTER TABLE people DROP CONSTRAINT people_deactivated_check');
        Schema::table('people', fn (Blueprint $table) => $table->dropColumn(['deactivated_at', 'reactivated_at']));
    }
};
