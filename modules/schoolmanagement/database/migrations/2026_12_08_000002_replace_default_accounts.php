<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trim the starter chart of accounts to what the madrasa uses: cash, bank,
 * opening capital and one income account per fund. Starter accounts are
 * removed only while no voucher line uses them.
 *
 * Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    /** Starter leaf accounts that are no longer wanted. */
    private const OLD_STARTER = [
        '1300', '1400', '1500', '2100', '2200',
        '4100', '4200', '4300', '4400', '4500', '4600', '4900',
        '5100', '5200', '5300', '5400', '5450', '5500', '5600', '5700', '5800', '5900',
    ];

    /** [code, name] — income accounts, one per fund. */
    private const INCOME = [
        ['4110', 'مدرسہ فیس'],
        ['4120', 'اسکول فیس'],
        ['4130', 'مسجد تعمیر'],
        ['4140', 'مسجد بکس فنڈ'],
        ['4150', 'ٹرسٹ'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('school_acc_accounts')) {
            return;
        }

        $used = DB::table('school_acc_voucher_lines')->pluck('account_id')->unique();

        DB::table('school_acc_accounts')
            ->whereIn('code', self::OLD_STARTER)
            ->where('is_group', false)
            ->whereNotIn('id', $used)
            ->delete();

        $incomeGroup = DB::table('school_acc_accounts')->where('code', '4000')->value('id');
        $now = now();

        foreach (self::INCOME as [$code, $name]) {
            if (DB::table('school_acc_accounts')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('school_acc_accounts')->insert([
                'code' => $code,
                'name' => $name,
                'type' => 'income',
                'parent_id' => $incomeGroup,
                'is_group' => false,
                'sub_type' => null,
                'zakat_eligible' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Accounts may already carry vouchers; nothing is removed on rollback.
    }
};
