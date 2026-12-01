<?php

declare(strict_types=1);

namespace Modules\MadrasaFunds\Services;

use Modules\MadrasaFunds\Models\Receipt;

/**
 * Contributes stat cards to the core home screen (AdminFilterHook::ADMIN_HOME_STATS).
 */
class HomeStatsService
{
    /**
     * @param  array<int, array<string, mixed>>  $cards
     * @return array<int, array<string, mixed>>
     */
    public function addStats(array $cards): array
    {
        $user = auth()->user();
        if (! $user || ! $user->can('madrasa_funds.view_any')) {
            return $cards;
        }

        $todayTotal = Receipt::query()
            ->active()
            ->whereDate('receipt_date', now()->toDateString())
            ->sum('amount');

        $cards[] = [
            'label' => mf_bi("Today's collection"),
            'value' => number_format((float) $todayTotal),
            'icon' => 'lucide:hand-coins',
            'url' => route('admin.madrasafunds.receipts.index'),
        ];

        return $cards;
    }
}
