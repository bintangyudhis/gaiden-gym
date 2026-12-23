<?php
namespace Database\Factories;
use App\Models\Member;
use App\Models\NotificationOutbox;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<NotificationOutbox> */
class NotificationOutboxFactory extends Factory {
    protected $model = NotificationOutbox::class;
    public function definition(): array {
        return ['member_id'=>Member::factory(),'channel'=>'whatsapp',
            'recipient'=>'081200000000','template'=>'bukti_bayar',
            'message'=>'Invoice sudah lunas.','dedupe_key'=>'tes-'.fake()->unique()->numerify('######'),
            'status'=>'pending'];
    }
}
