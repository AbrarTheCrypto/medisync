<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Everyone who can log in. The role decides which pages they get.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['member', 'doctor', 'admin'])->default('member');
            $table->string('demo_room', 16)->nullable()->index();   // set only for demo accounts
            $table->boolean('easy')->default(false);                // the Today page with big letters and few words
            $table->dateTime('blocked_at')->nullable();             // set by an admin: this account stays outside
            $table->date('seen_on')->nullable();                    // the day of the last visit, never the hour
            $table->rememberToken();
            $table->timestamps();
        });

        // Used by Laravel for "forgot password".
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
