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
        // Lo que haga una persona sube la versión. Vencer, que llegará con los plazos, no: puede llegar a la primera.
        DB::statement(<<<'SQL'
            ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_version_check CHECK (
                CASE action WHEN 'created' THEN version = 1 WHEN 'corrected' THEN version > 1 ELSE version >= 1 END
            )
            SQL);
        // Con «CASE», PostgreSQL no cuenta los elementos de algo que no es una lista. Los cambios con sentido tienen que
        // ser todos. Se cuentan aparte los que son un objeto, porque al filtrar se mira también dentro de las listas.
        DB::statement(<<<SQL
            ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_what_changed_check CHECK (
                CASE
                    WHEN action <> 'corrected' THEN what_changed IS NULL
                    WHEN what_changed IS NULL OR jsonb_typeof(what_changed) <> 'array' THEN false
                    ELSE jsonb_array_length(what_changed) > 0
                        AND NOT jsonb_path_exists(what_changed, '$[*].type() ? (@ != "object")')
                        AND jsonb_array_length(what_changed) = jsonb_array_length(jsonb_path_query_array(what_changed, '$[*] ? ({$this->validChange()})'))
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

    /** Uno de los campos de BlockerField, con lo que ponía antes y lo que pone después. No puede ser lo mismo, salvo en las opciones: ahí no se pueden comparar. */
    private function validChange(): string
    {
        $both = fn (string $rule): string => str_replace('SIDE', '@.before', $rule).' && '.str_replace('SIDE', '@.after', $rule);
        $text = $both('SIDE.type() == "string"');
        $area = $both('(SIDE.type() == "string" || SIDE.type() == "null")');
        $deadline = $both('(SIDE.type() == "null" || (SIDE.type() == "string" && SIDE like_regex "^[0-9]{4}-[0-9]{2}-[0-9]{2}$" && exists(SIDE.datetime("YYYY-MM-DD"))))');
        $options = $both('SIDE.type() == "array" && !exists(SIDE[*].type() ? (@ != "object"))'
            .' && !exists(SIDE[*] ? (!exists(@.text) || @.text.type() != "string" || !exists(@.recommended) || @.recommended.type() != "boolean"))');

        return '@.field.type() == "string" && ('
            .'((@.field == "feature" || @.field == "stopped" || @.field == "decision" || @.field == "context" || @.field == "consequence")'." && {$text} && @.before != @.after)"
            ." || (@.field == \"options\" && {$options})"
            ." || (@.field == \"suggested_area\" && {$area} && @.before != @.after)"
            ." || (@.field == \"suggested_deadline\" && {$deadline} && @.before != @.after))";
    }

    private function allowActions(string $actions): void
    {
        DB::statement('ALTER TABLE blocker_events DROP CONSTRAINT blocker_events_action_check');
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_action_check CHECK (action IN ({$actions}))");
    }
};
