<?php

namespace Database\Factories;

use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sport>
 */
class SportFactory extends Factory
{
    protected $model = Sport::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['فوتبال', 'والیبال', 'بسکتبال', 'فوتسال', 'تنیس', 'شنا']).' '.fake()->unique()->numerify('##'),
            'is_active' => true,
        ];
    }
}
