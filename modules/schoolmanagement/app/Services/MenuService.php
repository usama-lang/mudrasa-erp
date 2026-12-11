<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use App\Services\MenuService\AdminMenuItem;
use Illuminate\Support\Facades\Route;

class MenuService
{
    public function addMenu(array $groups): array
    {
        $groups[__('Main')][] = $this->getMenu();

        foreach ($this->getAcademicMenus() as $menu) {
            $groups[__('Main')][] = $menu;
        }

        return $groups;
    }

    /**
     * Attendance, hifz, exams and salaries, each as its own sidebar section
     * (and so its own row of tiles on the home screen).
     *
     * @return AdminMenuItem[]
     */
    public function getAcademicMenus(): array
    {
        $sections = [
            [
                'id' => 'school-attendance', 'label' => 'Attendance', 'icon' => 'lucide:clipboard-check', 'priority' => 3,
                'pattern' => 'school.attendance.*',
                'children' => [
                    ['Mark Attendance', 'lucide:clipboard-check', 'school.attendance.index', 'school_attendance.mark', 1],
                    ['Attendance Report', 'lucide:calendar-days', 'school.attendance.report', 'school_attendance.view', 2],
                ],
            ],
            [
                'id' => 'school-hifz', 'label' => 'Hifz & Nazra', 'icon' => 'lucide:book-open-text', 'priority' => 4,
                'pattern' => 'school.hifz.*',
                'children' => [
                    ['Daily Lesson', 'lucide:notebook-pen', 'school.hifz.index', 'school_hifz.record', 1],
                ],
            ],
            [
                'id' => 'school-exams', 'label' => 'Exams & Results', 'icon' => 'lucide:file-check-2', 'priority' => 5,
                'pattern' => 'school.hifz-exams.*|school.exams.*|school.subjects.*',
                'children' => [
                    ['Hifz Exams', 'lucide:book-open-check', 'school.hifz-exams.index', ['school_exam.view', 'school_exam.marks', 'school_exam.manage'], 1],
                    ['Hifz Exam Setup', 'lucide:sliders-horizontal', 'school.hifz-exams.setup', 'school_exam.manage', 2],
                    ['Exams', 'lucide:file-check-2', 'school.exams.index', ['school_exam.view', 'school_exam.marks', 'school_exam.manage'], 3],
                    ['Subjects', 'lucide:book-marked', 'school.subjects.index', 'school_exam.manage', 4],
                ],
            ],
            [
                'id' => 'school-accounts', 'label' => 'Accounts', 'icon' => 'lucide:landmark', 'priority' => 7,
                'pattern' => 'school.accounts.*',
                'children' => [
                    ['New Voucher', 'lucide:file-plus-2', 'school.accounts.vouchers.create', 'school_accounts.entry', 1],
                    ['Day Book', 'lucide:notebook-tabs', 'school.accounts.vouchers.index', 'school_accounts.view', 2],
                    ['Ledger', 'lucide:book-text', 'school.accounts.reports.ledger', 'school_accounts.view', 3],
                    ['Trial Balance', 'lucide:scale', 'school.accounts.reports.trial-balance', 'school_accounts.view', 4],
                    ['Income & Expenditure', 'lucide:trending-up', 'school.accounts.reports.income-expenditure', 'school_accounts.view', 5],
                    ['Balance Sheet', 'lucide:landmark', 'school.accounts.reports.balance-sheet', 'school_accounts.view', 6],
                    ['Fund Statement', 'lucide:wallet-cards', 'school.accounts.reports.funds', 'school_accounts.view', 7],
                    ['Chart of Accounts', 'lucide:list-tree', 'school.accounts.chart', 'school_accounts.manage', 8],
                ],
            ],
            [
                'id' => 'school-salaries', 'label' => 'Salaries', 'icon' => 'lucide:banknote', 'priority' => 6,
                'pattern' => 'school.salaries.*',
                'children' => [
                    ['Salary Sheet', 'lucide:banknote', 'school.salaries.index', 'school_salary.pay', 1],
                    ['Salary History', 'lucide:history', 'school.salaries.history', 'school_salary.view', 2],
                ],
            ],
        ];

        $menus = [];
        foreach ($sections as $section) {
            $children = [];
            $permissions = [];

            foreach ($section['children'] as [$label, $icon, $route, $perm, $priority]) {
                if (! Route::has($route)) {
                    continue;
                }
                $children[] = (new AdminMenuItem())->setAttributes([
                    'label' => bi($label),
                    'icon' => $icon,
                    'route' => route($route),
                    'active' => Route::is($route),
                    'priority' => $priority,
                    'permissions' => (array) $perm,
                ]);
                $permissions = array_merge($permissions, (array) $perm);
            }

            if (! $children) {
                continue;
            }

            $menus[] = (new AdminMenuItem())->setAttributes([
                'label' => bi($section['label']),
                'icon' => $section['icon'],
                'id' => $section['id'],
                'active' => Route::is(...explode('|', $section['pattern'])),
                'priority' => $section['priority'],
                'permissions' => array_values(array_unique($permissions)),
            ])->setChildren($children);
        }

        return $menus;
    }

    public function getMenu(): AdminMenuItem
    {
        $children = [
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Dashboard'),
                'icon' => 'lucide:layout-grid',
                'route' => route('school.dashboard'),
                'active' => Route::is('school.dashboard'),
                'priority' => 1,
                'permissions' => ['school_campus.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Campuses'),
                'icon' => 'lucide:building-2',
                'route' => route('school.campuses.index'),
                'active' => Route::is('school.campuses.*'),
                'priority' => 10,
                'permissions' => ['school_campus.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Departments'),
                'icon' => 'lucide:layers',
                'route' => route('school.departments.index'),
                'active' => Route::is('school.departments.*'),
                'priority' => 20,
                'permissions' => ['school_department.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Classes'),
                'icon' => 'lucide:book-open',
                'route' => route('school.classes.index'),
                'active' => Route::is('school.classes.*'),
                'priority' => 30,
                'permissions' => ['school_class.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Sections'),
                'icon' => 'lucide:columns-3',
                'route' => route('school.sections.index'),
                'active' => Route::is('school.sections.*'),
                'priority' => 40,
                'permissions' => ['school_section.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Teachers'),
                'icon' => 'lucide:user-round-check',
                'route' => route('school.teachers.index'),
                'active' => Route::is('school.teachers.*'),
                'priority' => 50,
                'permissions' => ['school_teacher.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Students'),
                'icon' => 'lucide:graduation-cap',
                'route' => route('school.students.index'),
                'active' => Route::is('school.students.*') && ! Route::is('school.students.former'),
                'priority' => 60,
                'permissions' => ['school_student.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Former Students'),
                'icon' => 'lucide:user-round-x',
                'route' => route('school.students.former'),
                'active' => Route::is('school.students.former'),
                'priority' => 61,
                'permissions' => ['school_student.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Fees'),
                'icon' => 'lucide:wallet',
                'route' => route('school.fees.index'),
                'active' => Route::is('school.fees.*') && ! Route::is('school.fees.reports.*', 'school.fees.sheet'),
                'priority' => 65,
                'permissions' => ['school_fee.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Student Fee List'),
                'icon' => 'lucide:list-checks',
                'route' => route('school.fees.sheet'),
                'active' => Route::is('school.fees.sheet'),
                'priority' => 65,
                'permissions' => ['school_fee.view'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Fee Reports'),
                'icon' => 'lucide:file-bar-chart',
                'route' => route('school.fees.reports.index'),
                'active' => Route::is('school.fees.reports.*'),
                'priority' => 66,
                'permissions' => ['school_fee.report'],
            ]),
            (new AdminMenuItem())->setAttributes([
                'label' => bi('Staff'),
                'icon' => 'lucide:users-round',
                'route' => route('school.staff.index'),
                'active' => Route::is('school.staff.*'),
                'priority' => 70,
                'permissions' => ['school_manager.view'],
            ]),
        ];

        return (new AdminMenuItem())->setAttributes([
            'label' => bi('School Management'),
            'icon' => 'lucide:school',
            'id' => 'school-management',
            'active' => Route::is('school.*'),
            'priority' => 2,
            'permissions' => ['school_campus.view', 'school_department.view', 'school_class.view', 'school_section.view', 'school_teacher.view', 'school_student.view'],
        ])->setChildren($children);
    }
}
