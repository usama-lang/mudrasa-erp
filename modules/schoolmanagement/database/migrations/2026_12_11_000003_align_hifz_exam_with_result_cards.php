<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hifz exam in the form of the madrasa's result card: seven subjects out of
 * 150, a flag for subjects that make up the overall average, and "gardan".
 *
 * The starter subjects are replaced only when nobody has edited them and no
 * exam uses them. Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    private const STARTER = ['ضبط' => 50, 'تجوید' => 10, 'لہجہ' => 10, 'ترجمہ' => 10, 'حاضری' => 10, 'سابقہ امتحان' => 10];

    /** [name, old name, total, source, on the paper, in the overall average] */
    private const SUBJECTS = [
        ['ضبط', 'ضبط', 50, 'manual', true, true],
        ['تجوید', 'تجوید', 20, 'manual', true, true],
        ['لہجہ', 'لہجہ', 10, 'manual', true, true],
        ['تربیتی نصاب', null, 20, 'manual', false, true],
        ['گزشتہ جائزہ', 'سابقہ امتحان', 10, 'previous_exam', false, false],
        ['حاضری', 'حاضری', 10, 'attendance', false, false],
        ['ترجمہ', 'ترجمہ', 30, 'manual', false, false],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('school_hifz_exam_entries', 'gardan')) {
            Schema::table('school_hifz_exam_entries', function (Blueprint $table) {
                $table->boolean('gardan')->default(false)->after('is_absent');
            });
        }

        if (Schema::hasColumn('school_hifz_exam_subjects', 'in_average')) {
            return;
        }
        Schema::table('school_hifz_exam_subjects', function (Blueprint $table) {
            $table->boolean('in_average')->default(false)->after('in_paper');
        });

        $current = DB::table('school_hifz_exam_subjects')->pluck('total_marks', 'name')->map(fn ($v) => (int) $v)->all();
        $untouched = $current == self::STARTER && ! DB::table('school_hifz_exams')->whereNotNull('structure')->exists();
        if (! $untouched) {
            DB::table('school_hifz_exam_subjects')->where('in_paper', true)->update(['in_average' => true]);

            return;
        }

        $now = now();
        foreach (self::SUBJECTS as $i => [$name, $oldName, $total, $source, $inPaper, $inAverage]) {
            $values = [
                'name' => $name,
                'total_marks' => $total,
                'source' => $source,
                'in_paper' => $inPaper,
                'in_average' => $inAverage,
                'sort_order' => $i + 1,
                'updated_at' => $now,
            ];
            $oldName === null
                ? DB::table('school_hifz_exam_subjects')->insert($values + ['created_at' => $now])
                : DB::table('school_hifz_exam_subjects')->where('name', $oldName)->update($values);
        }
    }

    public function down(): void
    {
        Schema::table('school_hifz_exam_subjects', fn (Blueprint $table) => $table->dropColumn('in_average'));
        Schema::table('school_hifz_exam_entries', fn (Blueprint $table) => $table->dropColumn('gardan'));
    }
};
