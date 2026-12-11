<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The charge a student paid before `effective_from`.
 */
class StudentFeeChange extends Model
{
    protected $table = 'school_student_fee_changes';

    protected $fillable = ['student_id', 'effective_from', 'old_monthly_fee', 'old_food_charges', 'changed_by'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'old_monthly_fee' => 'decimal:2',
            'old_food_charges' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
