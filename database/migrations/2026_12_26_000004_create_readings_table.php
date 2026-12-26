<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Blood pressure uses systolic, diastolic and pulse. Sugar and weight use value. Symptoms use note.
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['bp', 'sugar', 'weight', 'symptom']);
            $table->smallInteger('systolic')->unsigned()->nullable();
            $table->smallInteger('diastolic')->unsigned()->nullable();
            $table->smallInteger('pulse')->unsigned()->nullable();
            $table->decimal('value', 5, 1)->nullable();
            $table->string('context', 12)->nullable();              // arm for pressure, meal for sugar
            $table->string('note')->nullable();
            $table->dateTime('taken_at');
            $table->timestamps();
            $table->index(['person_id', 'type', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
