<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions for attendance, hifz/nazra progress, exams/results and salaries.
 * Upgrade-safe: literal strings only, DB::table() writes, idempotent.
 */
return new class () extends Migration {
    private const GROUPS = [
        'school_attendance' => ['school_attendance.mark', 'school_attendance.view'],
        'school_hifz' => ['school_hifz.record', 'school_hifz.view'],
        'school_exam' => ['school_exam.manage', 'school_exam.marks', 'school_exam.view'],
        'school_salary' => ['school_salary.pay', 'school_salary.view'],
    ];

    /** role name => permissions it receives */
    private const ROLE_GRANTS = [
        'superadmin' => '*',
        'admin' => '*',
        'campus_manager' => '*',
        'campus_main_manager' => '*',
        'campus_assistant_manager' => [
            'school_attendance.mark', 'school_attendance.view',
            'school_hifz.record', 'school_hifz.view',
            'school_exam.marks', 'school_exam.view',
        ],
        'teacher' => [
            'school_attendance.mark', 'school_attendance.view',
            'school_hifz.record', 'school_hifz.view',
            'school_exam.marks', 'school_exam.view',
        ],
        'exam_manager' => ['school_exam.manage', 'school_exam.marks', 'school_exam.view'],
        'exam_assistant_manager' => ['school_exam.marks', 'school_exam.view'],
        'campus_account_manager' => ['school_salary.pay', 'school_salary.view'],
        'campus_assistant_account_manager' => ['school_salary.view'],
        'accountant' => ['school_salary.pay', 'school_salary.view'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $guard = 'web';
        $now = now();
        $hasGroup = Schema::hasColumn('permissions', 'group_name');
        $all = [];

        foreach (self::GROUPS as $group => $names) {
            foreach ($names as $name) {
                $values = ['name' => $name, 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now];
                if ($hasGroup) {
                    $values['group_name'] = $group;
                }
                DB::table('permissions')->updateOrInsert(['name' => $name, 'guard_name' => $guard], $values);
                $all[] = $name;
            }
        }

        $permissionIds = DB::table('permissions')->where('guard_name', $guard)->whereIn('name', $all)->pluck('id', 'name');

        foreach (self::ROLE_GRANTS as $roleName => $grants) {
            // Role names exist in mixed case ("Superadmin", "Admin"), so match case-insensitively.
            $roles = DB::table('roles')->where('guard_name', $guard)->whereRaw('LOWER(name) = ?', [$roleName])->pluck('id');
            $names = $grants === '*' ? $all : $grants;

            foreach ($roles as $roleId) {
                foreach ($names as $permName) {
                    if (isset($permissionIds[$permName])) {
                        DB::table('role_has_permissions')->updateOrInsert([
                            'permission_id' => $permissionIds[$permName],
                            'role_id' => $roleId,
                        ]);
                    }
                }
            }
        }

        // Spatie caches permissions; make sure the new ones are picked up.
        try {
            app('cache')->forget('spatie.permission.cache');
        } catch (\Throwable) {
            // Cache unavailable during install/upgrade: Spatie rebuilds it lazily.
        }
    }

    public function down(): void
    {
        $names = array_merge(...array_values(self::GROUPS));
        $ids = DB::table('permissions')->where('guard_name', 'web')->whereIn('name', $names)->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
