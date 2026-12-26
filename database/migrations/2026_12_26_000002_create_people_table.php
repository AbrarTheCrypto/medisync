<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A person whose health is tracked. owner_id is empty until that person has an account.
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('relation', 30)->nullable();
            $table->smallInteger('birth_year')->unsigned()->nullable();
            $table->enum('sex', ['female', 'male', 'other'])->nullable();
            $table->string('blood_group', 3)->nullable();
            $table->string('conditions')->nullable();
            $table->string('allergies')->nullable();
            $table->smallInteger('target_systolic')->unsigned()->default(130);
            $table->smallInteger('target_diastolic')->unsigned()->default(80);
            $table->string('morning_time', 5)->default('08:00');
            $table->string('noon_time', 5)->default('14:00');
            $table->string('evening_time', 5)->default('18:00');
            $table->string('night_time', 5)->default('22:00');
            $table->string('card_code', 40)->nullable()->unique();  // public emergency card, off when empty
            $table->boolean('is_sample')->default(false);           // invented data that shows a new user how the app works
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
