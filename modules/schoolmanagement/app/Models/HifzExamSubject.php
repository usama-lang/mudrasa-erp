<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Model;

class HifzExamSubject extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_ATTENDANCE = 'attendance';

    public const SOURCE_PREVIOUS_EXAM = 'previous_exam';

    public const SOURCES = [self::SOURCE_MANUAL, self::SOURCE_ATTENDANCE, self::SOURCE_PREVIOUS_EXAM];

    protected $table = 'school_hifz_exam_subjects';

    protected $fillable = ['name', 'total_marks', 'source', 'in_paper', 'in_average', 'questions', 'sort_order'];

    protected function casts(): array
    {
        return ['total_marks' => 'integer', 'in_paper' => 'boolean', 'in_average' => 'boolean', 'questions' => 'array', 'sort_order' => 'integer'];
    }
}
