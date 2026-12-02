<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_students', function (Blueprint $table) {
            $table->text('submission_text')->nullable()->after('posted');
            $table->string('grade', 20)->nullable()->after('submission_text');
            $table->text('teacher_feedback')->nullable()->after('grade');
        });

        Schema::create('activity_student_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_student_id')->constrained('activity_students')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime', 127);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_student_files');

        Schema::table('activity_students', function (Blueprint $table) {
            $table->dropColumn(['submission_text', 'grade', 'teacher_feedback']);
        });
    }
};
