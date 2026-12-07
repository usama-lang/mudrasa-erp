<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Double-entry accounting: chart of accounts, funds (zakat, sadaqah, …),
 * vouchers and voucher lines. Seeds a starter chart, funds and permissions.
 *
 * Upgrade-safe: guarded creates, literal strings, DB::table() seeding.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_acc_accounts')) {
            Schema::create('school_acc_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name');
                $table->string('type', 20); // asset | liability | equity | income | expense
                $table->foreignId('parent_id')->nullable()->constrained('school_acc_accounts')->nullOnDelete();
                $table->boolean('is_group')->default(false);
                $table->string('sub_type', 20)->nullable(); // cash | bank
                $table->boolean('zakat_eligible')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['type', 'is_group']);
            });
        }

        if (! Schema::hasTable('school_acc_funds')) {
            Schema::create('school_acc_funds', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name');
                $table->boolean('is_restricted')->default(false); // e.g. zakat
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_acc_vouchers')) {
            Schema::create('school_acc_vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('voucher_no', 30)->unique();
                $table->string('type', 20); // receipt | payment | journal
                $table->date('date');
                $table->foreignId('fund_id')->constrained('school_acc_funds');
                $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
                $table->string('party', 150)->nullable(); // received from / paid to
                $table->string('reference', 100)->nullable(); // cheque no., bill no.
                $table->text('description')->nullable();
                $table->decimal('amount', 14, 2);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('cancel_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['date', 'type']);
            });
        }

        if (! Schema::hasTable('school_acc_voucher_lines')) {
            Schema::create('school_acc_voucher_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_id')->constrained('school_acc_vouchers')->cascadeOnDelete();
                $table->foreignId('account_id')->constrained('school_acc_accounts');
                $table->foreignId('fund_id')->constrained('school_acc_funds');
                $table->string('description', 255)->nullable();
                $table->decimal('debit', 14, 2)->default(0);
                $table->decimal('credit', 14, 2)->default(0);
                $table->timestamps();

                $table->index(['account_id', 'fund_id']);
            });
        }

        $this->seedChart();
        $this->seedFunds();
        $this->seedPermissions();
    }

    private function seedChart(): void
    {
        if (DB::table('school_acc_accounts')->exists()) {
            return;
        }

        $now = now();
        // [code, name, type, parent code, group, sub_type, zakat eligible]
        $chart = [
            ['1000', 'اثاثے', 'asset', null, true, null, false],
            ['1100', 'نقد (کیش ان ہینڈ)', 'asset', '1000', false, 'cash', false],
            ['1200', 'بینک', 'asset', '1000', false, 'bank', false],
            ['1300', 'پیشگی و وصول طلب', 'asset', '1000', false, null, false],
            ['1400', 'فرنیچر و سامان', 'asset', '1000', false, null, false],
            ['1500', 'عمارت', 'asset', '1000', false, null, false],
            ['2000', 'واجبات', 'liability', null, true, null, false],
            ['2100', 'قابل ادائیگی', 'liability', '2000', false, null, false],
            ['2200', 'امانتیں', 'liability', '2000', false, null, false],
            ['3000', 'سرمایہ و فنڈز', 'equity', null, true, null, false],
            ['3100', 'ابتدائی سرمایہ', 'equity', '3000', false, null, false],
            ['4000', 'آمدن', 'income', null, true, null, false],
            ['4100', 'فیس طلبہ', 'income', '4000', false, null, false],
            ['4200', 'زکوٰۃ وصولی', 'income', '4000', false, null, false],
            ['4300', 'صدقات و خیرات', 'income', '4000', false, null, false],
            ['4400', 'عطیات', 'income', '4000', false, null, false],
            ['4500', 'تعمیری چندہ', 'income', '4000', false, null, false],
            ['4600', 'کھانے کے چارجز', 'income', '4000', false, null, false],
            ['4900', 'دیگر آمدن', 'income', '4000', false, null, false],
            ['5000', 'اخراجات', 'expense', null, true, null, false],
            ['5100', 'تنخواہیں اساتذہ و عملہ', 'expense', '5000', false, null, false],
            ['5200', 'طلبہ کا کھانا', 'expense', '5000', false, null, true],
            ['5300', 'طلبہ کے وظائف', 'expense', '5000', false, null, true],
            ['5400', 'کتب و تعلیمی سامان (طلبہ)', 'expense', '5000', false, null, true],
            ['5450', 'طلبہ کا علاج', 'expense', '5000', false, null, true],
            ['5500', 'بجلی، گیس، پانی', 'expense', '5000', false, null, false],
            ['5600', 'کرایہ', 'expense', '5000', false, null, false],
            ['5700', 'مرمت و دیکھ بھال', 'expense', '5000', false, null, false],
            ['5800', 'تعمیرات', 'expense', '5000', false, null, false],
            ['5900', 'متفرق اخراجات', 'expense', '5000', false, null, false],
        ];

        $ids = [];
        foreach ($chart as [$code, $name, $type, $parent, $group, $subType, $zakat]) {
            $ids[$code] = DB::table('school_acc_accounts')->insertGetId([
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'parent_id' => $parent ? $ids[$parent] : null,
                'is_group' => $group,
                'sub_type' => $subType,
                'zakat_eligible' => $zakat,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function seedFunds(): void
    {
        if (DB::table('school_acc_funds')->exists()) {
            return;
        }

        $now = now();
        $funds = [
            ['GEN', 'عام فنڈ', false, 'روزمرہ آمدن و اخراجات'],
            ['ZAK', 'زکوٰۃ فنڈ', true, 'صرف مستحق طلبہ پر خرچ'],
            ['SAD', 'صدقات فنڈ', false, null],
            ['ATY', 'عطیات فنڈ', false, null],
            ['FEE', 'فیس فنڈ', false, null],
            ['TAM', 'تعمیراتی فنڈ', false, 'صرف تعمیر و مرمت پر خرچ'],
        ];

        foreach ($funds as [$code, $name, $restricted, $description]) {
            DB::table('school_acc_funds')->insert([
                'code' => $code,
                'name' => $name,
                'is_restricted' => $restricted,
                'description' => $description,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function seedPermissions(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $guard = 'web';
        $now = now();
        $all = ['school_accounts.view', 'school_accounts.entry', 'school_accounts.cancel', 'school_accounts.manage'];
        $hasGroup = Schema::hasColumn('permissions', 'group_name');

        foreach ($all as $name) {
            $values = ['name' => $name, 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now];
            if ($hasGroup) {
                $values['group_name'] = 'school_accounts';
            }
            DB::table('permissions')->updateOrInsert(['name' => $name, 'guard_name' => $guard], $values);
        }

        $grants = [
            'superadmin' => $all,
            'admin' => $all,
            'campus_main_manager' => $all,
            'campus_manager' => ['school_accounts.view', 'school_accounts.entry'],
            'accountant' => ['school_accounts.view', 'school_accounts.entry'],
            'campus_account_manager' => ['school_accounts.view', 'school_accounts.entry', 'school_accounts.cancel'],
            'campus_assistant_account_manager' => ['school_accounts.view', 'school_accounts.entry'],
        ];

        $permissionIds = DB::table('permissions')->where('guard_name', $guard)->whereIn('name', $all)->pluck('id', 'name');

        foreach ($grants as $roleName => $names) {
            $roleIds = DB::table('roles')->where('guard_name', $guard)->whereRaw('LOWER(name) = ?', [$roleName])->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($names as $name) {
                    DB::table('role_has_permissions')->updateOrInsert(['permission_id' => $permissionIds[$name], 'role_id' => $roleId]);
                }
            }
        }

        try {
            app('cache')->forget('spatie.permission.cache');
        } catch (\Throwable) {
            // rebuilt lazily
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_acc_voucher_lines');
        Schema::dropIfExists('school_acc_vouchers');
        Schema::dropIfExists('school_acc_funds');
        Schema::dropIfExists('school_acc_accounts');

        $ids = DB::table('permissions')->where('name', 'like', 'school_accounts.%')->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
