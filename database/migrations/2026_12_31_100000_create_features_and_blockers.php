<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// La organización va en cada fila y en cada clave: no se unen dos cosas de organizaciones distintas, ni un
// bloqueo y una feature de proyectos distintos.
// Solo añade: la versión anterior puede seguir en marcha mientras se despliega esta.
return new class extends Migration
{
    public function up(): void
    {
        $this->createFeatures();
        $this->createBlockers();
        $this->createOptions();
        $this->createEvents();
    }

    public function down(): void
    {
        if (DB::table('features')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perderían las features, los bloqueos y su historial. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        Schema::dropIfExists('blocker_events');
        DB::statement('DROP FUNCTION IF EXISTS blocker_events_only_grows');
        Schema::dropIfExists('blocker_options');
        Schema::dropIfExists('blockers');
        Schema::dropIfExists('features');
    }

    private function createFeatures(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            // Con 512 caracteres de cuatro bytes, su índice sigue cabiendo en lo que admite PostgreSQL (2704 bytes).
            $table->string('name', 512);
            // El nombre como se lee, sin mayúsculas ni lo que no se ve: es lo que no se puede repetir.
            $table->text('read_as');
            $table->date('target_date')->nullable();
            $table->string('task_url', 2048)->nullable();
            $table->timestampsTz();
            $table->unique(['organization_id', 'project_id', 'id'], 'features_organization_id_project_id_id_unique');
        });
        DB::statement('ALTER TABLE features ADD CONSTRAINT features_project_foreign FOREIGN KEY (organization_id, project_id) REFERENCES projects (organization_id, id) ON DELETE RESTRICT');
        // Con «lower», aunque ya esté en minúsculas: sobre la columna sola, PostgreSQL la trataría como una clave, y
        // cambiar el nombre de una feature esperaría a quien crea a la vez un bloqueo en ella.
        DB::statement('CREATE UNIQUE INDEX features_name_unique ON features (project_id, lower(read_as))');
        DB::statement("ALTER TABLE features ADD CONSTRAINT features_name_check CHECK (btrim(name) <> '')");
        DB::statement("ALTER TABLE features ADD CONSTRAINT features_task_url_check CHECK (task_url LIKE 'https://%')");
    }

    private function createBlockers(): void
    {
        Schema::create('blockers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('feature_id');
            $table->unsignedBigInteger('created_by_id');
            // Uno por formulario abierto: el mismo envío no crea dos bloqueos, aunque llegue dos veces.
            $table->uuid('submission_id')->unique('blockers_submission_id_unique');
            $table->string('status');
            $table->string('stopped', 120);
            $table->string('decision', 2000);
            $table->string('context', 2000);
            $table->string('consequence', 2000);
            $table->string('answer_type');
            // Aparte del área y de la fecha que decida el líder, para que nada las confunda.
            $table->unsignedBigInteger('suggested_area_id')->nullable();
            $table->date('suggested_deadline')->nullable();
            // El primero sube con cualquier cambio; el segundo, solo si cambia el texto.
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('text_version')->default(1);
            $table->timestampsTz();
            $table->unique(['organization_id', 'id'], 'blockers_organization_id_id_unique');
            $table->index(['organization_id', 'project_id', 'status']);
            $table->index(['organization_id', 'project_id', 'feature_id']);
            $table->index(['organization_id', 'created_by_id']);
            $table->index(['organization_id', 'suggested_area_id']);
        });
        DB::statement('ALTER TABLE blockers ADD CONSTRAINT blockers_feature_foreign FOREIGN KEY (organization_id, project_id, feature_id) REFERENCES features (organization_id, project_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE blockers ADD CONSTRAINT blockers_created_by_foreign FOREIGN KEY (organization_id, created_by_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE blockers ADD CONSTRAINT blockers_suggested_area_foreign FOREIGN KEY (organization_id, suggested_area_id) REFERENCES areas (organization_id, id) ON DELETE RESTRICT');
        DB::statement("ALTER TABLE blockers ADD CONSTRAINT blockers_texts_check CHECK (btrim(stopped) <> '' AND btrim(decision) <> '' AND btrim(context) <> '' AND btrim(consequence) <> '')");
        DB::statement("ALTER TABLE blockers ADD CONSTRAINT blockers_status_check CHECK (status IN ('pending_approval', 'returned', 'waiting', 'objected', 'pending_review', 'unresolved', 'resolved', 'discarded', 'cancelled'))");
        DB::statement("ALTER TABLE blockers ADD CONSTRAINT blockers_answer_type_check CHECK (answer_type IN ('options', 'free_text'))");
        // Un cambio de texto es también un cambio.
        DB::statement('ALTER TABLE blockers ADD CONSTRAINT blockers_versions_check CHECK (text_version >= 1 AND version >= text_version)');
    }

    private function createOptions(): void
    {
        Schema::create('blocker_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('blocker_id');
            $table->unsignedSmallInteger('position');
            $table->string('text', 200);
            $table->boolean('is_recommended')->default(false);
            $table->unique(['blocker_id', 'position'], 'blocker_options_position_unique');
            $table->index(['organization_id', 'blocker_id']);
        });
        DB::statement('ALTER TABLE blocker_options ADD CONSTRAINT blocker_options_blocker_foreign FOREIGN KEY (organization_id, blocker_id) REFERENCES blockers (organization_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE blocker_options ADD CONSTRAINT blocker_options_position_check CHECK (position BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE blocker_options ADD CONSTRAINT blocker_options_text_check CHECK (btrim(text) <> '')");
        DB::statement('CREATE UNIQUE INDEX blocker_options_text_unique ON blocker_options (blocker_id, lower(text))');
        DB::statement('CREATE UNIQUE INDEX blocker_options_one_recommended ON blocker_options (blocker_id) WHERE is_recommended');
    }

    private function createEvents(): void
    {
        Schema::create('blocker_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('blocker_id');
            $table->unsignedBigInteger('actor_id');
            $table->string('action');
            $table->timestampTz('occurred_at');
            $table->index(['organization_id', 'blocker_id', 'id']);
            $table->index(['organization_id', 'actor_id']);
        });
        DB::statement('ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_blocker_foreign FOREIGN KEY (organization_id, blocker_id) REFERENCES blockers (organization_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_actor_foreign FOREIGN KEY (organization_id, actor_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');
        DB::statement("ALTER TABLE blocker_events ADD CONSTRAINT blocker_events_action_check CHECK (action IN ('created'))");

        // «OR REPLACE» porque migrate:fresh borra las tablas, pero no las funciones.
        // El historial solo crece, también para quien escribe directamente en la base de datos.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION blocker_events_only_grows() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'El historial de los bloqueos solo crece: no se cambia ni se borra';
            END
            $$;
            CREATE TRIGGER blocker_events_keep_rows BEFORE UPDATE OR DELETE ON blocker_events
                FOR EACH ROW EXECUTE FUNCTION blocker_events_only_grows();
            CREATE TRIGGER blocker_events_keep_table BEFORE TRUNCATE ON blocker_events
                FOR EACH STATEMENT EXECUTE FUNCTION blocker_events_only_grows();
            SQL);
    }
};
