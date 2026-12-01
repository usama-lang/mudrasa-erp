<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryPayment extends Model
{
    public const METHODS = ['cash', 'bank', 'cheque', 'online'];

    protected $table = 'school_salary_payments';

    protected $fillable = [
        'teacher_id',
        'campus_id',
        'month',
        'basic',
        'allowances',
        'deductions',
        'net',
        'paid_on',
        'method',
        'remarks',
        'paid_by',
    ];

    protected function casts(): array
    {
        return [
            'basic' => 'decimal:2',
            'allowances' => 'decimal:2',
            'deductions' => 'decimal:2',
            'net' => 'decimal:2',
            'paid_on' => 'date',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class)->withTrashed();
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
