<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Lo que decide quien aprueba va en el bloqueo, aparte de lo sugerido, y también en su evento: la persona y la
// fecha se podrán cambiar después, y el historial tiene que seguir diciendo qué se aprobó.
// Solo añade: la versión anterior sigue creando y corrigiendo mientras se despliega esta. Lo que no puede es abrir
// un bloqueo que ya se haya aprobado con la nueva, porque no conoce esa acción; se arregla al acabar el despliegue.
return new class extends Migration
{
    private const array TABLES = ['blockers', 'blocker_events'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('area_id')->nullable();
                $table->unsignedBigInteger('assignee_id')->nullable();
                $table->string('summary', 200)->nullable();
                $table->date('deadline')->nullable();
                $table->index(['organization_id', 'area_id']);
                $table->index(['organization_id', 'assignee_id']);
            });
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_area_foreign FOREIGN KEY (organization_id, area_id) REFERENCES areas (organization_id, id) ON DELETE RESTRICT");
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_assignee_foreign FOREIGN KEY (organization_id, assignee_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT");
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_summary_check CHECK (btrim(summary) <> '')");
        }

        // No se espera sin saber a quién ni hasta cuándo.
        DB::statement("ALTER TABLE blockers ADD CONSTRAINT blockers_waiting_check CHECK (status <> 'waiting' OR num_nulls(area_id, assignee_id, summary, deadline) = 0)");
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_approval_check CHECK (num_nonnulls(area_id, assignee_id, summary, deadline) = CASE action WHEN 'approved' THEN 4 ELSE 0 END)");
        $this->allowActions("'created', 'corrected', 'approved'", raising: "'corrected', 'approved'");
    }

    public function down(): void
    {
        if (DB::table('blocker_events')->where('action', 'approved')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perdería qué se ha aprobado y a quién se espera. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        $this->allowActions("'created', 'corrected'", raising: "'corrected'");
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_approval_check');
        DB::statement('ALTER TABLE blockers DROP CONSTRAINT blockers_waiting_check');

        // Con sus columnas se van sus claves, sus índices y lo que se comprueba de ellas.
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['area_id', 'assignee_id', 'summary', 'deadline']));
        }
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
