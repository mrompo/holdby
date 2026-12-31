<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Las cinco tablas de spatie/laravel-permission son las que publica la librería, con equipos, y con lo que
// HoldBy necesita que impida la base de datos. El equipo es el proyecto (ADR 0010).
// Solo añade: la versión anterior puede seguir en marcha mientras se despliega esta.
return new class extends Migration
{
    /** Lo que da cada rol inicial (RF-02). Escrito aquí: una migración publicada no cambia con el código. */
    private const array ROLES = [
        'leader' => self::PERMISSIONS,
        'deputy' => self::PERMISSIONS,
        'member' => ['view_dashboard', 'create_blockers', 'create_features', 'propose_delays'],
    ];

    private const array PERMISSIONS = [
        'view_dashboard', 'create_blockers', 'create_features', 'propose_delays', 'decide_delays', 'approve_blockers',
        'return_blockers', 'discard_blockers', 'cancel_blockers', 'review_answers', 'close_features', 'reopen_features',
        'add_members',
    ];

    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestampsTz();
            $table->unique(['organization_id', 'id'], 'projects_organization_id_id_unique');
        });
        // Empieza por la organización, así que sirve también para listar sus proyectos.
        DB::statement('CREATE UNIQUE INDEX projects_name_unique ON projects (organization_id, lower(name))');

        $this->createPermissionTables();
        $this->restrictPermissionTables();
        $this->createInitialRoles();
        $this->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (DB::table('projects')->exists()) {
            throw new RuntimeException('No se puede deshacer esta migración: se perderían los proyectos y quién está en cada uno. Para volver atrás, restaura una copia de la base de datos anterior a ella.');
        }

        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('projects');
        $this->forgetCachedPermissions();
    }

    private function createPermissionTables(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestampsTz();
            $table->unique(['name', 'guard_name']);
        });

        // Un rol sin proyecto, como los iniciales, vale en cualquiera.
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->nullable()->index('roles_team_foreign_key_index');
            $table->string('name');
            $table->string('guard_name');
            $table->timestampsTz();
            // Los iniciales no tienen proyecto, y sin esto dos nulos no chocan: habría dos líderes distintos.
            $table->unique(['project_id', 'name', 'guard_name'])->nullsNotDistinct();
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('project_id')->index('model_has_permissions_team_foreign_key_index');
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->primary(['project_id', 'permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->unsignedBigInteger('project_id');
            // La organización va en la fila y en las dos claves: no se unen un proyecto y una persona de dos distintas.
            $table->unsignedBigInteger('organization_id');
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
            $table->primary(['project_id', 'role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    private function restrictPermissionTables(): void
    {
        $permissions = "'".implode("', '", self::PERMISSIONS)."'";
        DB::statement("ALTER TABLE permissions ADD CONSTRAINT permissions_name_check CHECK (name IN ({$permissions}))");
        // Los permisos solo vienen del rol: la librería también deja darlos sueltos.
        DB::statement('ALTER TABLE model_has_permissions ADD CONSTRAINT model_has_permissions_none CHECK (false)');

        DB::statement('ALTER TABLE model_has_roles ADD CONSTRAINT model_has_roles_project_foreign FOREIGN KEY (organization_id, project_id) REFERENCES projects (organization_id, id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE model_has_roles ADD CONSTRAINT model_has_roles_person_foreign FOREIGN KEY (organization_id, model_id) REFERENCES people (organization_id, id) ON DELETE RESTRICT');
        // Solo las personas tienen roles: la clave anterior da por hecho que model_id es de una.
        DB::statement("ALTER TABLE model_has_roles ADD CONSTRAINT model_has_roles_model_type_check CHECK (model_type = 'person')");
        DB::statement('CREATE UNIQUE INDEX model_has_roles_one_role_per_person ON model_has_roles (project_id, model_id, model_type)');
    }

    private function createInitialRoles(): void
    {
        $now = now();
        $row = fn (string $name): array => ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];

        $permissions = [];

        foreach (self::PERMISSIONS as $name) {
            $permissions[$name] = DB::table('permissions')->insertGetId($row($name));
        }

        foreach (self::ROLES as $role => $names) {
            $roleId = DB::table('roles')->insertGetId($row($role));
            DB::table('role_has_permissions')->insert(array_map(
                fn (string $name): array => ['permission_id' => $permissions[$name], 'role_id' => $roleId],
                $names,
            ));

            // Un índice no puede preguntar por el nombre del rol: lleva su identificador.
            if ($role !== 'member') {
                DB::statement("CREATE UNIQUE INDEX model_has_roles_one_{$role} ON model_has_roles (project_id) WHERE role_id = {$roleId}");
            }
        }
    }

    private function forgetCachedPermissions(): void
    {
        Cache::forget('spatie.permission.cache');
    }
};
