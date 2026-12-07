<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherLine extends Model
{
    protected $table = 'school_acc_voucher_lines';

    protected $fillable = [
        'voucher_id',
        'account_id',
        'fund_id',
        'description',
        'debit',
        'credit',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(AccountFund::class, 'fund_id');
    }

    /**
     * Lines of vouchers that count (not cancelled), optionally up to/after dates
     * and for a campus.
     */
    public function scopePosted(Builder $query, ?int $campusId = null): Builder
    {
        return $query->whereHas('voucher', function (Builder $v) use ($campusId) {
            $v->whereNull('cancelled_at')->when($campusId, fn ($q) => $q->where('campus_id', $campusId));
        });
    }
}
