<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// El motivo va en el evento: si se devuelve dos veces, hay dos motivos y los dos se conservan.
// Solo añade: la versión anterior sigue funcionando mientras se despliega esta. Lo que no puede es abrir un bloqueo que
// ya se haya devuelto o descartado con la nueva, porque no conoce esas acciones; se arregla al acabar el despliegue.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blocker_events', fn (Blueprint $table) => $table->string('reason', 2000)->nullable());
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_reason_check CHECK ((reason IS NOT NULL) = (action IN ('returned', 'discarded')) AND btrim(reason) <> '')");
        $this->allowActions("'created', 'corrected', 'approved', 'returned', 'discarded'", raising: "'corrected', 'approved', 'returned', 'discarded'");
    }

    public function down(): void
    {
        if (DB::table('blocker_events')->whereNotNull('reason')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perdería por qué se ha devuelto o descartado algo. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        $this->allowActions("'created', 'corrected', 'approved'", raising: "'corrected', 'approved'");
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_reason_check');
        Schema::table('blocker_events', fn (Blueprint $table) => $table->dropColumn('reason'));
    }

    /** @param string $raising Las que suben la versión del bloqueo. */
    private function allowActions(string $actions, string $raising): void
    {
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_action_check');
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_action_check CHECK (action IN ({$actions}))");
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_version_check');
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_version_check CHECK (CASE WHEN action = 'created' THEN version = 1 WHEN action IN ({$raising}) THEN version > 1 ELSE version >= 1 END)");
    }
};
