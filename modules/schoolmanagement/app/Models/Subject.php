<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\SchoolManagement\Database\Factories\SubjectFactory;

class Subject extends Model
{
    use HasFactory;

    protected $table = 'school_subjects';

    protected $fillable = [
        'class_id',
        'name',
        'total_marks',
        'pass_marks',
        'sort_order',
    ];

    protected static function newFactory(): SubjectFactory
    {
        return SubjectFactory::new();
    }

    protected function casts(): array
    {
        return [
            'total_marks' => 'integer',
            'pass_marks' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
