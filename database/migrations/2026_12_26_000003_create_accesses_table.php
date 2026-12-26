<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permission given by a person to a helper: view only, or view and manage.
        Schema::create('accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('level', ['view', 'manage']);
            $table->timestamps();
            $table->unique(['person_id', 'user_id']);
        });

        // One-time links. "helper" gives access, "owner" hands the whole profile over.
        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->enum('kind', ['helper', 'owner']);
            $table->enum('level', ['view', 'manage'])->default('view');
            $table->string('token_hash', 64)->unique();             // the link itself is never stored
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invites');
        Schema::dropIfExists('accesses');
    }
};
