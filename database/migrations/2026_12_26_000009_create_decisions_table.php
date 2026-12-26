<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the admins decided about doctors, complaints and accounts. The line stays when the admin or the account is gone.
        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('demo_room', 16)->nullable()->index();   // written down, because the admin can be gone before his line
            $table->string('action', 20);
            $table->string('about', 80);                            // the name as it was at that moment
            $table->string('note', 500)->nullable();                // the reason, or the text of the complaint
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decisions');
    }
};
