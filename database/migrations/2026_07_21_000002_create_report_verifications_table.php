<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_placement_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('role', 32);
            $table->uuid('uuid')->unique();
            $table->timestamps();

            $table->unique(['student_placement_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_verifications');
    }
};
