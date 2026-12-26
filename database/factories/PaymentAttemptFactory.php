<?php
namespace Database\Factories;
use App\Models\Invoice;
use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<PaymentAttempt> */
class PaymentAttemptFactory extends Factory {
    protected $model = PaymentAttempt::class;
    public function definition(): array {
        return ['invoice_id'=>Invoice::factory(),'gateway'=>'midtrans',
            'order_id'=>'GG-INV-'.fake()->unique()->numerify('######').'-'.fake()->bothify('??##'),
            'amount'=>300000,'snap_token'=>'token-uji','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v4/redirection/token-uji',
            'status'=>'pending','expires_at'=>now()->addDay()];
    }
}
