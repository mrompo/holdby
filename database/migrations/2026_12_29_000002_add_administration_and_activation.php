<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            // Quien administra HoldBy no pertenece a ninguna organización (ADR 0015).
            $table->foreignId('organization_id')->nullable()->change();
            $table->boolean('is_holdby_admin')->default(false);
            $table->boolean('is_organization_admin')->default(false);
            // Activada ahora, y activada alguna vez: entonces su correo ya no se corrige.
            $table->timestampTz('activated_at')->nullable();
            $table->timestampTz('first_activated_at')->nullable();
            $table->unique(['organization_id', 'id'], 'people_organization_id_id_unique');
        });

        DB::statement('ALTER TABLE people ADD CONSTRAINT people_level_check CHECK (is_holdby_admin = (organization_id IS NULL))');
        DB::statement('ALTER TABLE people ADD CONSTRAINT people_organization_admin_check CHECK (NOT is_organization_admin OR organization_id IS NOT NULL)');
        // Quien ya tenía contraseña ya entraba: sigue activado.
        DB::statement('UPDATE people SET activated_at = created_at, first_activated_at = created_at WHERE password IS NOT NULL');
        // Lo que está activado se ha activado alguna vez, también tras desactivar y volver a activar.
        DB::statement('ALTER TABLE people ADD CONSTRAINT people_activation_check CHECK (activated_at IS NULL OR first_activated_at IS NOT NULL)');

        Schema::table('organizations', function (Blueprint $table) {
            $table->unsignedBigInteger('first_admin_id')->nullable()->index();
        });

        DB::statement('CREATE UNIQUE INDEX organizations_name_unique ON organizations (lower(name))');
        // Junto con el identificador de la organización: el primer administrador es de los suyos.
        DB::statement('ALTER TABLE organizations ADD CONSTRAINT organizations_first_admin_foreign FOREIGN KEY (id, first_admin_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');

        // Un solo enlace por persona, y solo su huella.
        Schema::create('activation_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained('people')->cascadeOnDelete();
            $table->foreignId('given_by_id')->index()->constrained('people')->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('created_at');
        });

        Schema::create('link_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('person_id')->index();
            $table->foreignId('actor_id')->index()->constrained('people')->restrictOnDelete();
            $table->string('type');
            $table->timestampTz('occurred_at');
            $table->index(['organization_id', 'id']);
        });

        // Con la organización: el registro de una no puede hablar de la persona de otra.
        DB::statement('ALTER TABLE link_events ADD CONSTRAINT link_events_person_foreign FOREIGN KEY (organization_id, person_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');
        DB::statement("ALTER TABLE link_events ADD CONSTRAINT link_events_type_check CHECK (type IN ('given', 'used', 'email_corrected', 'revoked'))");

        // El registro solo crece, también para quien escribe directamente en la base de datos.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION link_events_only_grows() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'El registro de enlaces solo crece: no se cambia ni se borra';
            END
            $$;
            CREATE TRIGGER link_events_keep_rows BEFORE UPDATE OR DELETE ON link_events
                FOR EACH ROW EXECUTE FUNCTION link_events_only_grows();
            CREATE TRIGGER link_events_keep_table BEFORE TRUNCATE ON link_events
                FOR EACH STATEMENT EXECUTE FUNCTION link_events_only_grows();
            SQL);
    }

    public function down(): void
    {
        // Ni las cuentas de HoldBy ni el registro de enlaces caben en la estructura anterior. No se borran solos.
        if (DB::table('people')->where('is_holdby_admin', true)->exists() || DB::table('link_events')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perderían las cuentas que administran HoldBy o el registro de enlaces. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        Schema::dropIfExists('link_events');
        DB::statement('DROP FUNCTION IF EXISTS link_events_only_grows');
        Schema::dropIfExists('activation_links');

        DB::statement('ALTER TABLE organizations DROP CONSTRAINT organizations_first_admin_foreign');
        DB::statement('DROP INDEX organizations_name_unique');
        Schema::table('organizations', fn (Blueprint $table) => $table->dropColumn('first_admin_id'));

        DB::statement('ALTER TABLE people DROP CONSTRAINT people_level_check');
        DB::statement('ALTER TABLE people DROP CONSTRAINT people_organization_admin_check');
        DB::statement('ALTER TABLE people DROP CONSTRAINT people_activation_check');
        Schema::table('people', function (Blueprint $table) {
            $table->dropUnique('people_organization_id_id_unique');
            $table->dropColumn(['is_holdby_admin', 'is_organization_admin', 'activated_at', 'first_activated_at']);
            $table->foreignId('organization_id')->nullable(false)->change();
        });
    }
};
