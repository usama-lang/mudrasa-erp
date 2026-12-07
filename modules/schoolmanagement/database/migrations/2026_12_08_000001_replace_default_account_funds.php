<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replace the starter funds with the madrasa's own funds.
 *
 * Starter funds are removed only while no voucher uses them, so real data is
 * never lost. Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    private const OLD_STARTER = ['GEN', 'ZAK', 'SAD', 'ATY', 'FEE', 'TAM'];

    /** [code, name] */
    private const FUNDS = [
        ['MFEE', 'مدرسہ فیس'],
        ['SFEE', 'اسکول فیس'],
        ['MTAM', 'مسجد تعمیر'],
        ['MBOX', 'مسجد بکس فنڈ'],
        ['TRST', 'ٹرسٹ'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('school_acc_funds')) {
            return;
        }

        $usedFundIds = DB::table('school_acc_vouchers')->pluck('fund_id')
            ->merge(DB::table('school_acc_voucher_lines')->pluck('fund_id'))
            ->unique();

        DB::table('school_acc_funds')
            ->whereIn('code', self::OLD_STARTER)
            ->whereNotIn('id', $usedFundIds)
            ->delete();

        $now = now();
        foreach (self::FUNDS as [$code, $name]) {
            if (DB::table('school_acc_funds')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('school_acc_funds')->insert([
                'code' => $code,
                'name' => $name,
                'is_restricted' => false,
                'description' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Funds may already carry vouchers; nothing is removed on rollback.
    }
};
