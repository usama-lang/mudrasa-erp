<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hifz exam: para-range categories, subjects with their own totals and
 * questions per category, exams, and one marks row per student per exam.
 *
 * Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_hifz_exam_categories')) {
            Schema::create('school_hifz_exam_categories', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('from_para');
                $table->unsignedTinyInteger('to_para');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_hifz_exam_subjects')) {
            Schema::create('school_hifz_exam_subjects', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->unsignedSmallInteger('total_marks');
                // manual | attendance | previous_exam
                $table->string('source', 20)->default('manual');
                // {"category id": number of questions}; a missing category has one mark, no questions
                $table->json('questions')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_hifz_exams')) {
            Schema::create('school_hifz_exams', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
                $table->string('name', 150);
                $table->string('session', 30)->nullable();
                $table->date('exam_date');
                // Categories and subjects as they were when the first marks were entered.
                $table->json('structure')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_hifz_exam_entries')) {
            Schema::create('school_hifz_exam_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('exam_id')->constrained('school_hifz_exams')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('school_students')->cascadeOnDelete();
                $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->decimal('paras', 4, 1)->nullable();
                $table->boolean('is_absent')->default(false);
                // {"subject id": [marks of question 1, question 2, ...]}
                $table->json('marks')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['exam_id', 'student_id'], 'school_hifz_exam_entry_unique');
            });
        }

        $this->seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('school_hifz_exam_entries');
        Schema::dropIfExists('school_hifz_exams');
        Schema::dropIfExists('school_hifz_exam_subjects');
        Schema::dropIfExists('school_hifz_exam_categories');
    }

    /**
     * Starting set the madrasa asked for; totals and questions are edited on the setup screen.
     */
    private function seedDefaults(): void
    {
        if (DB::table('school_hifz_exam_categories')->exists() || DB::table('school_hifz_exam_subjects')->exists()) {
            return;
        }

        $now = now();
        $questions = [];
        foreach ([13, 20, 27, 30] as $to) {
            $id = DB::table('school_hifz_exam_categories')->insertGetId(['from_para' => 1, 'to_para' => $to, 'created_at' => $now, 'updated_at' => $now]);
            $questions[$id] = 3;
        }

        $subjects = [
            ['ضبط', 50, 'manual', $questions],
            ['تجوید', 10, 'manual', null],
            ['لہجہ', 10, 'manual', null],
            ['ترجمہ', 10, 'manual', null],
            ['حاضری', 10, 'attendance', null],
            ['سابقہ امتحان', 10, 'previous_exam', null],
        ];
        foreach ($subjects as $i => [$name, $total, $source, $perCategory]) {
            DB::table('school_hifz_exam_subjects')->insert([
                'name' => $name,
                'total_marks' => $total,
                'source' => $source,
                'questions' => $perCategory ? json_encode($perCategory) : null,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
