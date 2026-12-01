<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Modules\SchoolManagement\Models\FeeReceipt;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\Teacher;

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
        if (! $user) {
            return $cards;
        }

        $campusId = SchoolScopeService::getUserCampusId($user);

        if ($user->can('school_student.view')) {
            $count = Student::query()
                ->where('enrollment_status', 'enrolled')
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->count();

            $cards[] = [
                'label' => bi('Students'),
                'value' => number_format($count),
                'icon' => 'lucide:graduation-cap',
                'url' => route('school.students.index'),
            ];
        }

        if ($user->can('school_attendance.view') || $user->can('school_attendance.mark')) {
            $cards[] = [
                'label' => bi('Present today'),
                'value' => number_format(app(AttendanceService::class)->presentToday($campusId)),
                'icon' => 'lucide:clipboard-check',
                'url' => $user->can('school_attendance.mark') ? route('school.attendance.index') : route('school.attendance.report'),
            ];
        }

        if ($user->can('school_teacher.view')) {
            $count = Teacher::query()
                ->where('status', 'active')
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->count();

            $cards[] = [
                'label' => bi('Teachers'),
                'value' => number_format($count),
                'icon' => 'lucide:user-round-check',
                'url' => route('school.teachers.index'),
            ];
        }

        if ($user->can('school_fee.view')) {
            $collected = FeeReceipt::query()
                ->active()
                ->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->sum('amount_paid');

            $cards[] = [
                'label' => bi('Fees this month'),
                'value' => number_format((float) $collected),
                'icon' => 'lucide:wallet',
                'url' => route('school.fees.index'),
            ];
        }

        return $cards;
    }
}
