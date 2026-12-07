<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SchoolManagement\Database\Factories\AccountFactory;

class Account extends Model
{
    use HasFactory;

    public const TYPES = ['asset', 'liability', 'equity', 'income', 'expense'];

    /** Types whose normal balance is on the debit side. */
    public const DEBIT_NATURE = ['asset', 'expense'];

    protected $table = 'school_acc_accounts';

    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'is_group',
        'sub_type',
        'zakat_eligible',
        'is_active',
    ];

    protected static function newFactory(): AccountFactory
    {
        return AccountFactory::new();
    }

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'zakat_eligible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function isDebitNature(): bool
    {
        return in_array($this->type, self::DEBIT_NATURE, true);
    }

    public function isCashOrBank(): bool
    {
        return in_array($this->sub_type, ['cash', 'bank'], true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('code');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VoucherLine::class);
    }

    /** Accounts that can be posted to (not group headings). */
    public function scopePostable(Builder $query): Builder
    {
        return $query->where('is_group', false)->where('is_active', true);
    }

    public function scopeCashOrBank(Builder $query): Builder
    {
        return $query->whereIn('sub_type', ['cash', 'bank']);
    }
}
