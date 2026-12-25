<?php

namespace Database\Factories;

use App\Models\ClosureDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClosureDay> */
class ClosureDayFactory extends Factory
{
    protected $model = ClosureDay::class;

    public function definition(): array
    {
        return [
            'closed_on' => now()->addDays(7)->toDateString(),
            'name' => 'Perawatan fasilitas',
        ];
    }
}
