<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_subjects')) {
            Schema::create('school_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->string('name');
                $table->unsignedSmallInteger('total_marks')->default(100);
                $table->unsignedSmallInteger('pass_marks')->default(40);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['class_id', 'name'], 'school_subject_unique_name');
            });
        }

        if (! Schema::hasTable('school_exams')) {
            Schema::create('school_exams', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
                $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->string('name');
                $table->string('session', 30)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_exam_marks')) {
            Schema::create('school_exam_marks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_id')->constrained('school_exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('school_students')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('school_subjects')->cascadeOnDelete();
                $table->decimal('obtained_marks', 6, 2)->nullable();
                $table->boolean('is_absent')->default(false);
                $table->timestamps();

                $table->unique(['exam_id', 'student_id', 'subject_id'], 'school_exam_mark_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_exam_marks');
        Schema::dropIfExists('school_exams');
        Schema::dropIfExists('school_subjects');
    }
};
