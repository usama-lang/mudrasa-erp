<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles for running a campus:
 * - Admin and campus_main_manager get every madrasa (school_*) permission.
 * - New campus_accounts_exam role: accounts, fees, salaries and exams, with
 *   read access to students, teachers and classes.
 *
 * Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    private const ACCOUNTS_EXAM = [
        'school_accounts.view', 'school_accounts.entry', 'school_accounts.cancel',
        'school_fee.view', 'school_fee.collect', 'school_fee.report', 'school_fee.delete',
        'school_salary.view', 'school_salary.pay',
        'school_exam.view', 'school_exam.marks', 'school_exam.manage',
        'school_student.view', 'school_teacher.view', 'school_class.view', 'school_campus.view',
    ];

    public function up(): void
    {
        // Allow the new staff type on campus users (keeps every existing value; still required).
        if (Schema::hasTable('school_campus_users')) {
            Schema::table('school_campus_users', function (Blueprint $table) {
                $table->enum('role_type', [
                    'main_manager',
                    'assistant_manager',
                    'account_manager',
                    'assistant_account_manager',
                    'exam_manager',
                    'exam_assistant_manager',
                    'accounts_exam',
                    'teacher',
                ])->change();
            });
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $guard = 'web';
        $now = now();

        DB::table('roles')->updateOrInsert(
            ['name' => 'campus_accounts_exam', 'guard_name' => $guard],
            ['name' => 'campus_accounts_exam', 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now]
        );

        // Filtered in PHP: LIKE escaping differs between MySQL and SQLite.
        $schoolPermissionIds = DB::table('permissions')->where('guard_name', $guard)->pluck('id', 'name')
            ->filter(fn ($id, $name) => str_starts_with((string) $name, 'school_'));

        $grant = function (string $roleName, iterable $permissionIds) use ($guard): void {
            $roleIds = DB::table('roles')->where('guard_name', $guard)->whereRaw('LOWER(name) = ?', [$roleName])->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->updateOrInsert(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
            }
        };

        $grant('admin', $schoolPermissionIds->values());
        $grant('campus_main_manager', $schoolPermissionIds->values());
        $grant('campus_accounts_exam', $schoolPermissionIds->only(self::ACCOUNTS_EXAM)->values());

        try {
            app('cache')->forget('spatie.permission.cache');
        } catch (\Throwable) {
            // rebuilt lazily
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('name', 'campus_accounts_exam')->value('id');
        if ($roleId) {
            DB::table('role_has_permissions')->where('role_id', $roleId)->delete();
            DB::table('model_has_roles')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
