<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A doctor sends a certificate. Members can choose the doctor only after an admin says yes.
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('bmdc_no', 20);
            $table->string('specialty', 60);
            $table->string('hospital', 120);
            $table->string('district', 40);
            $table->string('certificate')->nullable();              // private file, never public
            $table->enum('status', ['pending', 'verified', 'rejected', 'suspended'])->default('pending');
            $table->string('admin_note')->nullable();
            $table->timestamps();
        });

        // A member asks, the doctor reads the report and answers.
        Schema::create('checkups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();      // the advice stays when a doctor leaves
            $table->foreignId('asked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('question');
            $table->enum('status', ['sent', 'seen', 'answered', 'closed'])->default('sent');
            $table->text('advice')->nullable();
            $table->date('next_visit')->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });

        // Someone reports a doctor. If the admin agrees, the doctor's score drops.
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();        // the report stays when the member leaves
            $table->text('reason');
            $table->enum('status', ['open', 'upheld', 'dismissed'])->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('checkups');
        Schema::dropIfExists('doctors');
    }
};
