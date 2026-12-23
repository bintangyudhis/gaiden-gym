<?php
namespace Database\Factories;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Payment> */
class PaymentFactory extends Factory {
    protected $model = Payment::class;
    public function definition(): array {
        return ['invoice_id'=>Invoice::factory(),
            'member_id'=>fn (array $a) => Invoice::find($a['invoice_id'])?->member_id,
            'reference'=>'PAY-'.fake()->unique()->numerify('########'),
            'amount'=>100000,'method'=>'transfer','status'=>'confirmed','paid_at'=>now()];
    }
}
