<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->index()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email');
            // Opcional: hay métodos de entrada sin contraseña (ADR 0013).
            $table->string('password')->nullable();
            $table->timestampsTz();
        });

        // Un correo es de una sola persona, se escriba como se escriba.
        DB::statement('CREATE UNIQUE INDEX people_email_unique ON people (lower(email))');
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
