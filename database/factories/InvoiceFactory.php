<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'number' => 'INV-'.fake()->unique()->numerify('######'),
            'amount' => 250000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(7)->toDateString(),
        ];
    }
}
