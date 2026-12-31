<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Una corrección dice qué ha cambiado, en la misma fila que su evento: no puede faltar ni cambiarse después.
// Cada evento guarda también a qué versión del bloqueo llega. Los que ya hay son de crearlo, que es siempre la primera.
// Solo añade: la versión anterior sigue creando bloqueos mientras se despliega esta. Lo que no puede es abrir
// uno que ya se haya corregido con la nueva, porque no conoce esa acción; se arregla al acabar el despliegue.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blocker_events', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1);
            $table->jsonb('what_changed')->nullable();
        });
        $this->allowActions("'created', 'corrected'");
        // Una acción que llegue después puede no cambiar la versión: aprobar no toca lo que dice el bloqueo.
        DB::statement(<<<'SQL'
            ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_version_check CHECK (
                CASE action WHEN 'created' THEN version = 1 WHEN 'corrected' THEN version > 1 ELSE version >= 1 END
            )
            SQL);
        // Con «CASE», PostgreSQL no cuenta los elementos de algo que no es una lista.
        DB::statement(<<<'SQL'
            ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_what_changed_check CHECK (
                CASE
                    WHEN action <> 'corrected' THEN what_changed IS NULL
                    WHEN what_changed IS NULL OR jsonb_typeof(what_changed) <> 'array' THEN false
                    ELSE jsonb_array_length(what_changed) > 0
                END
            )
            SQL);
    }

    public function down(): void
    {
        if (DB::table('blocker_events')->where('action', 'corrected')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perdería qué se ha corregido en los bloqueos. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_what_changed_check');
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_version_check');
        $this->allowActions("'created'");
        Schema::table('blocker_events', function (Blueprint $table) {
            $table->dropColumn(['version', 'what_changed']);
        });
    }

    private function allowActions(string $actions): void
    {
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_action_check');
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_action_check CHECK (action IN ({$actions}))");
    }
};
