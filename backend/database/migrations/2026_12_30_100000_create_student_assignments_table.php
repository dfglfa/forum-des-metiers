<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which topic a student attends in which presentation slot. Kept apart from the student's
        // own choices, because an assigned topic need not be one of them.
        Schema::create('student_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('slot_option_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'tag_id']);
            $table->unique(['student_id', 'slot_option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_assignments');
    }
};
