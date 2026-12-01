<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SchoolManagement\Models\Exam;
use Modules\SchoolManagement\Models\SchoolClass;

class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'class_id' => SchoolClass::factory(),
            'campus_id' => null,
            'name' => $this->faker->randomElement(['سہ ماہی امتحان', 'ششماہی امتحان', 'سالانہ امتحان']),
            'session' => now()->format('Y') . '-' . now()->addYear()->format('y'),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ];
    }
}
