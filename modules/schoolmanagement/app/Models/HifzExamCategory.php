<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A para range students are examined in, e.g. 1–13.
 */
class HifzExamCategory extends Model
{
    protected $table = 'school_hifz_exam_categories';

    protected $fillable = ['from_para', 'to_para'];

    protected function casts(): array
    {
        return ['from_para' => 'integer', 'to_para' => 'integer'];
    }
}
