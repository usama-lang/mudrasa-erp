<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\SchoolManagement\Models\Account;

class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'code' => (string) $this->faker->unique()->numberBetween(6000, 9999),
            'name' => $this->faker->words(2, true),
            'type' => 'expense',
            'parent_id' => null,
            'is_group' => false,
            'sub_type' => null,
            'zakat_eligible' => false,
            'is_active' => true,
        ];
    }

    public function cash(): static
    {
        return $this->state(['type' => 'asset', 'sub_type' => 'cash']);
    }

    public function income(): static
    {
        return $this->state(['type' => 'income']);
    }
}
