<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The donor card of an account: I can give this blood in this district.
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('blood_group', 3);
            $table->string('district', 20);
            $table->string('phone', 20);                            // only shown after "I can give"
            $table->date('last_given_on')->nullable();              // empty means never
            $table->boolean('is_ready')->default(true);             // false is a pause
            $table->timestamps();
            $table->index(['district', 'blood_group']);
        });

        // Somebody needs blood. It closes by itself after needed_on.
        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('blood_group', 3);
            $table->unsignedTinyInteger('bags');
            $table->string('hospital', 120);
            $table->string('district', 20);
            $table->date('needed_on');
            $table->string('phone', 20);                            // only shown to a donor who said yes
            $table->string('note', 200)->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->index(['district', 'needed_on']);
        });

        // A donor said "I can give". Without this row nobody sees a phone number.
        Schema::create('blood_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blood_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['blood_request_id', 'donor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_answers');
        Schema::dropIfExists('blood_requests');
        Schema::dropIfExists('donors');
    }
};
