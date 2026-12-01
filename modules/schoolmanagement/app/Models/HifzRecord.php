<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HifzRecord extends Model
{
    public const QUALITIES = ['excellent', 'good', 'average', 'weak'];

    protected $table = 'school_hifz_records';

    protected $fillable = [
        'student_id',
        'date',
        'sabaq',
        'sabqi',
        'manzil',
        'quality',
        'remarks',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
