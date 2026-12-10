<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DialogResult;
use App\Models\Dialog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Dialog> */
final class DialogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'manager_id' => User::factory(),
            'client_name' => fake()->name(),
            'client_phone' => fake()->numerify('+7 (9##) ###-##-##'),
            'result' => DialogResult::NO_SALE,
            'started_at' => now()->subDay(),
        ];
    }

    public function sale(): static
    {
        return $this->state(['result' => DialogResult::SALE]);
    }

    public function abandoned(): static
    {
        return $this->state(['result' => DialogResult::ABANDONED]);
    }
}
