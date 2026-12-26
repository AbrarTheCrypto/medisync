<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per medicine. morning, noon, evening and night hold how many tablets to take.
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('morning', 4, 2)->default(0);
            $table->decimal('noon', 4, 2)->default(0);
            $table->decimal('evening', 4, 2)->default(0);
            $table->decimal('night', 4, 2)->default(0);
            $table->unsignedTinyInteger('every')->default(1);       // days to the next dose: 1 daily, 2 every other day, 7 weekly, 30 monthly
            $table->enum('food', ['before', 'after', 'with', 'empty', 'any'])->default('any');
            $table->enum('shape', ['round', 'oval', 'capsule'])->default('round');
            $table->string('colour', 12)->default('white');
            $table->decimal('stock', 6, 2)->nullable();             // tablets at home, empty means nobody has counted them
            $table->date('expires_on')->nullable();                 // the date printed on the strip
            $table->dateTime('starts_at');                          // doses before this moment are not asked
            $table->dateTime('ends_at')->nullable();                // the end of a course, empty means it goes on
            $table->dateTime('stopped_at')->nullable();             // stopped by the family, or a new row has the new dose
            $table->timestamps();
        });

        // One row for every dose that was taken. No row means it was not taken.
        Schema::create('doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date');
            $table->enum('slot', ['morning', 'noon', 'evening', 'night']);
            $table->decimal('used', 4, 2)->default(0);              // tablets that left the stock, given back on undo
            $table->timestamps();
            $table->unique(['medicine_id', 'date', 'slot']);
            $table->index(['person_id', 'date']);
        });

        // Every time tablets were bought or counted. The taken ones are in doses.
        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('kind', ['bought', 'counted']);
            $table->decimal('before', 6, 2);
            $table->decimal('after', 6, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_entries');
        Schema::dropIfExists('doses');
        Schema::dropIfExists('medicines');
    }
};
