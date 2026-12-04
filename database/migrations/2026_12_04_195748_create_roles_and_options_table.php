<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('description', 120)->nullable();
            $table->timestampsTz();
        });

        Schema::create('role_user', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
            // Consulta inversa: roles de un usuario.
            $table->index('user_id');
        });

        // Opciones del menú por rol.
        Schema::create('role_options', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50);
            $table->string('path', 120)->unique();
            $table->string('icon', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestampsTz();
        });

        Schema::create('role_role_option', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('role_option_id')->constrained('role_options')->cascadeOnDelete();
            $table->primary(['role_id', 'role_option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_role_option');
        Schema::dropIfExists('role_options');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
    }
};
