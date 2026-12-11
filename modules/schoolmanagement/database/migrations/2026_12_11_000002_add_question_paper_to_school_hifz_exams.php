<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Question paper of the hifz exam: which subjects are on it, and its questions.
 *
 * Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('school_hifz_exam_subjects', 'in_paper')) {
            Schema::table('school_hifz_exam_subjects', function (Blueprint $table) {
                $table->boolean('in_paper')->default(false)->after('source');
            });

            DB::table('school_hifz_exam_subjects')->whereIn('name', ['ضبط', 'تجوید', 'لہجہ'])->update(['in_paper' => true]);
        }

        if (! Schema::hasColumn('school_hifz_exams', 'paper')) {
            Schema::table('school_hifz_exams', function (Blueprint $table) {
                // {"category id": {"subject id": ["question 1", "question 2", ...]}}
                $table->json('paper')->nullable()->after('structure');
            });
        }
    }

    public function down(): void
    {
        Schema::table('school_hifz_exam_subjects', fn (Blueprint $table) => $table->dropColumn('in_paper'));
        Schema::table('school_hifz_exams', fn (Blueprint $table) => $table->dropColumn('paper'));
    }
};
