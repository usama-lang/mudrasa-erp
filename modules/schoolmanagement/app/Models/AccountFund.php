<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\SchoolManagement\Database\Factories\AccountFundFactory;

/**
 * A pool of money tracked separately (general, zakat, sadaqah, construction …).
 * Restricted funds (zakat) may only be spent on zakat-eligible accounts.
 */
class AccountFund extends Model
{
    use HasFactory;

    protected $table = 'school_acc_funds';

    protected $fillable = [
        'code',
        'name',
        'is_restricted',
        'description',
        'is_active',
    ];

    protected static function newFactory(): AccountFundFactory
    {
        return AccountFundFactory::new();
    }

    protected function casts(): array
    {
        return [
            'is_restricted' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
