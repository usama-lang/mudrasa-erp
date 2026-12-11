<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HifzExam extends Model
{
    protected $table = 'school_hifz_exams';

    protected $fillable = ['campus_id', 'name', 'session', 'exam_date', 'structure', 'paper', 'created_by'];

    protected function casts(): array
    {
        return ['exam_date' => 'date', 'structure' => 'array', 'paper' => 'array'];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(HifzExamEntry::class, 'exam_id');
    }
}
