<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->unique()->constrained('persons')->restrictOnDelete();
            $table->string('username', 20);
            $table->string('email', 120)->unique();
            $table->string('password');
            $table->enum('status', ['ACTIVE', 'INACTIVE', 'BLOCKED'])->default('ACTIVE');
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['status', 'created_at']);
        });

        DB::statement('CREATE UNIQUE INDEX users_username_unique ON users (lower(username))');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
