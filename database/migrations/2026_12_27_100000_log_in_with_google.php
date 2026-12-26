<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();       // empty: this account only logs in with Google
            $table->string('google_id', 64)->nullable()->unique();  // the number of the Google account, it never changes
            $table->dateTime('email_verified_at')->nullable();      // set when a code from a mail or Google has proven the address
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'email_verified_at']);
        });
    }
};
