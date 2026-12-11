<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use App\Enums\Hooks\AdminFilterHook;
use App\Enums\Hooks\PermissionFilterHook;
use App\Support\Facades\Hook;

class ModuleService
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly HomeStatsService $homeStatsService
    ) {
    }

    /**
     * Bootstrap the module services.
     */
    public function bootstrap(): void
    {
        // Register sidebar menu
        Hook::addFilter(AdminFilterHook::ADMIN_MENU_GROUPS_BEFORE_SORTING, [$this->menuService, 'addMenu']);

        // Stat cards on the core home screen (users land on the tile home after login)
        Hook::addFilter(AdminFilterHook::ADMIN_HOME_STATS, [$this->homeStatsService, 'addStats']);

        // Register permissions
        Hook::addFilter(PermissionFilterHook::PERMISSION_GROUPS, [$this, 'addPermissions']);
    }

    public function addPermissions(array $groups): array
    {
        return array_merge($groups, self::getPermissions());
    }

    public static function getPermissions(): array
    {
        return [
            [
                'group_name' => 'school_campus',
                'permissions' => ['school_campus.view', 'school_campus.create', 'school_campus.edit', 'school_campus.delete'],
            ],
            [
                'group_name' => 'school_department',
                'permissions' => ['school_department.view', 'school_department.create', 'school_department.edit', 'school_department.delete'],
            ],
            [
                'group_name' => 'school_class',
                'permissions' => ['school_class.view', 'school_class.create', 'school_class.edit', 'school_class.delete'],
            ],
            [
                'group_name' => 'school_section',
                'permissions' => ['school_section.view', 'school_section.create', 'school_section.edit', 'school_section.delete'],
            ],
            [
                'group_name' => 'school_teacher',
                'permissions' => ['school_teacher.view', 'school_teacher.create', 'school_teacher.edit', 'school_teacher.delete'],
            ],
            [
                'group_name' => 'school_student',
                'permissions' => ['school_student.view', 'school_student.create', 'school_student.edit', 'school_student.delete'],
            ],
            [
                'group_name' => 'school_fee',
                'permissions' => ['school_fee.view', 'school_fee.collect', 'school_fee.report', 'school_fee.delete', 'school_fee.set'],
            ],
            [
                'group_name' => 'school_report',
                'permissions' => ['school_report.view'],
            ],
            [
                'group_name' => 'school_attendance',
                'permissions' => ['school_attendance.mark', 'school_attendance.view'],
            ],
            [
                'group_name' => 'school_hifz',
                'permissions' => ['school_hifz.record', 'school_hifz.view'],
            ],
            [
                'group_name' => 'school_exam',
                'permissions' => ['school_exam.manage', 'school_exam.marks', 'school_exam.view'],
            ],
            [
                'group_name' => 'school_salary',
                'permissions' => ['school_salary.pay', 'school_salary.view'],
            ],
            [
                'group_name' => 'school_accounts',
                'permissions' => ['school_accounts.view', 'school_accounts.entry', 'school_accounts.cancel', 'school_accounts.manage'],
            ],
        ];
    }
}
