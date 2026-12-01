<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Subject;

class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'class_id' => SchoolClass::factory(),
            'name' => $this->faker->unique()->randomElement(['قرآن', 'تجوید', 'فقہ', 'حدیث', 'عربی', 'اردو', 'ریاضی', 'انگریزی', 'سیرت', 'تفسیر']),
            'total_marks' => 100,
            'pass_marks' => 40,
            'sort_order' => 0,
        ];
    }
}
