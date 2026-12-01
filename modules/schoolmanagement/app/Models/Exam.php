<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SchoolManagement\Database\Factories\ExamFactory;

class Exam extends Model
{
    use HasFactory;

    protected $table = 'school_exams';

    protected $fillable = [
        'campus_id',
        'class_id',
        'name',
        'session',
        'start_date',
        'end_date',
    ];

    protected static function newFactory(): ExamFactory
    {
        return ExamFactory::new();
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
}
