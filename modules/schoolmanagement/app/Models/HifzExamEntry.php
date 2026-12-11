<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's paras and marks in one hifz exam.
 */
class HifzExamEntry extends Model
{
    protected $table = 'school_hifz_exam_entries';

    protected $fillable = ['exam_id', 'student_id', 'class_id', 'paras', 'is_absent', 'gardan', 'marks', 'updated_by'];

    protected function casts(): array
    {
        return ['paras' => 'float', 'is_absent' => 'boolean', 'gardan' => 'boolean', 'marks' => 'array'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(HifzExam::class, 'exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
