<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SchoolManagement\Models\AccountFund;

class AccountFundFactory extends Factory
{
    protected $model = AccountFund::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->lexify('F???')),
            'name' => $this->faker->words(2, true),
            'is_restricted' => false,
            'description' => null,
            'is_active' => true,
        ];
    }

    public function restricted(): static
    {
        return $this->state(['is_restricted' => true]);
    }
}
