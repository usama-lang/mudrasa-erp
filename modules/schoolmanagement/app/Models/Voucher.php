<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    public const TYPE_RECEIPT = 'receipt';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_JOURNAL = 'journal';

    public const TYPES = [self::TYPE_RECEIPT, self::TYPE_PAYMENT, self::TYPE_JOURNAL];

    /** Voucher number prefix per type. */
    public const PREFIXES = [self::TYPE_RECEIPT => 'RV', self::TYPE_PAYMENT => 'PV', self::TYPE_JOURNAL => 'JV'];

    protected $table = 'school_acc_vouchers';

    protected $fillable = [
        'voucher_no',
        'type',
        'date',
        'fund_id',
        'campus_id',
        'party',
        'reference',
        'description',
        'amount',
        'created_by',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class)->orderByDesc('debit')->orderBy('id');
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(AccountFund::class, 'fund_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }
}
