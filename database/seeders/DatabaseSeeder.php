<?php

namespace Database\Seeders;

use App\Models\BodyMeasurement;
use App\Models\ClosureDay;
use App\Models\Coupon;
use App\Models\PersonalTrainingSession;
use App\Models\Enquiry;
use App\Models\Equipment;
use App\Models\GymClass;
use App\Models\Member;
use App\Models\MembershipPackage;
use App\Models\NotificationOutbox;
use App\Models\PaymentAttempt;
use App\Models\Trainer;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Data demo fiktif untuk mencoba panel. Ganti nama, harga, dan
     * kata sandi sebelum dipakai sungguhan.
     */
    public function run(): void
    {
        // Seeder demo tidak boleh jalan di produksi, kata sandi
        // contohnya sudah diketahui semua orang dari README.
        if (app()->environment('production')) {
            $this->command?->error('Seeder demo ditolak di lingkungan produksi.');

            return;
        }
        $this->call(RoleSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@gaidengym.test'],
            ['name' => 'Admin Gaiden Gym', 'password' => Hash::make('password'), 'phone' => '081200000001'],
        );
        $admin->assignRole('admin');

        $staff = User::firstOrCreate(
            ['email' => 'staff@gaidengym.test'],
            ['name' => 'Staff Gaiden Gym', 'password' => Hash::make('password'), 'phone' => '081200000002'],
        );
        $staff->assignRole('staff');

        $packages = collect([
            ['name' => 'Pelajar 1 Bulan', 'description' => 'Akses gym setiap hari, khusus pelajar dengan kartu pelajar aktif.', 'duration_days' => 30, 'price' => 150000, 'sort' => 1],
            ['name' => 'Reguler 1 Bulan', 'description' => 'Akses gym dan semua kelas reguler selama 30 hari.', 'duration_days' => 30, 'price' => 250000, 'sort' => 2],
            ['name' => 'Reguler 3 Bulan', 'description' => 'Akses gym dan semua kelas reguler selama 90 hari, lebih hemat.', 'duration_days' => 90, 'price' => 650000, 'sort' => 3],
            ['name' => 'Tahunan', 'description' => 'Akses penuh 365 hari termasuk kelas dan satu sesi personal trainer.', 'duration_days' => 365, 'price' => 2200000, 'sort' => 4],
        ])->map(fn (array $data) => MembershipPackage::updateOrCreate(['name' => $data['name']], $data + ['is_active' => true]));

        $trainers = collect([
            ['name' => 'Raka Pradana', 'specialty' => 'Angkat beban dan strength'],
            ['name' => 'Sinta Maharani', 'specialty' => 'Yoga dan mobilitas'],
            ['name' => 'Dimas Saputra', 'specialty' => 'HIIT dan conditioning'],
        ])->map(fn (array $data) => Trainer::updateOrCreate(['name' => $data['name']], $data + ['is_active' => true]));

        $classes = [
            ['name' => 'Yoga Pagi', 'trainer' => 1, 'day_of_week' => 1, 'starts_at' => '07:00:00', 'ends_at' => '08:00:00', 'capacity' => 20],
            ['name' => 'Strength Dasar', 'trainer' => 0, 'day_of_week' => 2, 'starts_at' => '17:00:00', 'ends_at' => '18:00:00', 'capacity' => 15],
            ['name' => 'HIIT Sore', 'trainer' => 2, 'day_of_week' => 3, 'starts_at' => '17:30:00', 'ends_at' => '18:15:00', 'capacity' => 25],
            ['name' => 'Yoga Pagi', 'trainer' => 1, 'day_of_week' => 5, 'starts_at' => '07:00:00', 'ends_at' => '08:00:00', 'capacity' => 20],
            ['name' => 'Strength Lanjutan', 'trainer' => 0, 'day_of_week' => 6, 'starts_at' => '09:00:00', 'ends_at' => '10:00:00', 'capacity' => 12],
        ];
        foreach ($classes as $data) {
            GymClass::updateOrCreate(
                ['name' => $data['name'], 'day_of_week' => $data['day_of_week'], 'starts_at' => $data['starts_at']],
                [
                    'trainer_id' => $trainers[$data['trainer']]->id,
                    'ends_at' => $data['ends_at'],
                    'capacity' => $data['capacity'],
                    'is_active' => true,
                ],
            );
        }

        $memberUser = User::firstOrCreate(
            ['email' => 'member@gaidengym.test'],
            ['name' => 'Budi Santoso', 'password' => Hash::make('password'), 'phone' => '081200000003'],
        );
        $memberUser->assignRole('member');

        $member = Member::updateOrCreate(
            ['email' => 'member@gaidengym.test'],
            [
                'user_id' => $memberUser->id,
                'name' => 'Budi Santoso',
                'phone' => '081200000003',
                'joined_at' => now()->toDateString(),
                'status' => 'active',
            ],
        );

        if (! $member->activeMembership()) {
            app(MembershipService::class)->activate($member, $packages[1], paid: true, paymentMethod: 'transfer');
        }

        Coupon::updateOrCreate(
            ['code' => 'COBA10'],
            [
                'name' => 'Promo contoh diskon 10 persen',
                'discount_percent' => 10,
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addDays(30)->toDateString(),
                'max_uses' => 50,
                'is_active' => true,
            ],
        );

        BodyMeasurement::updateOrCreate(
            ['member_id' => $member->id, 'measured_on' => now()->toDateString()],
            ['weight_kg' => 72.5, 'height_cm' => 170, 'body_fat_percent' => 20.1, 'muscle_mass_kg' => 31.8, 'waist_cm' => 85],
        );

        PersonalTrainingSession::updateOrCreate(
            ['member_id' => $member->id, 'trainer_id' => $trainers[0]->id, 'scheduled_at' => now()->addDay()->setTime(17, 0)],
            ['duration_minutes' => 60, 'status' => 'scheduled', 'focus' => 'Strength dasar'],
        );

        foreach ([
            ['code' => 'TM-01', 'name' => 'Treadmill', 'category' => 'Kardio', 'quantity' => 4, 'location' => 'Area kardio', 'maintenance_interval_days' => 90],
            ['code' => 'DB-01', 'name' => 'Dumbbell set 2,5 sampai 30 kg', 'category' => 'Beban bebas', 'quantity' => 1, 'location' => 'Area beban bebas', 'maintenance_interval_days' => 180],
            ['code' => 'SM-01', 'name' => 'Smith machine', 'category' => 'Mesin', 'quantity' => 1, 'location' => 'Area mesin', 'maintenance_interval_days' => 90],
            ['code' => 'SP-01', 'name' => 'Sepeda statis', 'category' => 'Kardio', 'quantity' => 3, 'location' => 'Area kardio', 'maintenance_interval_days' => 60],
        ] as $data) {
            Equipment::updateOrCreate(['code' => $data['code']], $data + [
                'status' => 'available',
                'purchased_at' => now()->subMonths(6)->toDateString(),
                'last_maintained_at' => now()->subDays(10)->toDateString(),
            ]);
        }

        ClosureDay::updateOrCreate(
            ['closed_on' => now()->addDays(14)->toDateString()],
            ['name' => 'Perawatan fasilitas contoh', 'note' => 'Data demo, hapus atau ganti tanggalnya.'],
        );

        $demoInvoice = $member->invoices()->latest('id')->first();
        if ($demoInvoice) {
            PaymentAttempt::updateOrCreate(
                ['order_id' => $demoInvoice->number.'-DEMO'],
                ['invoice_id' => $demoInvoice->id, 'gateway' => 'midtrans',
                 'amount' => $demoInvoice->amount, 'status' => 'settled',
                 'payment_type' => 'bank_transfer', 'settled_at' => now()->subDay()],
            );
            NotificationOutbox::updateOrCreate(
                ['dedupe_key' => 'demo-bukti-bayar'],
                ['member_id' => $member->id, 'channel' => 'whatsapp',
                 'recipient' => $member->phone ?? '081200000000', 'template' => 'bukti_bayar',
                 'message' => 'Halo '.$member->name.', invoice '.$demoInvoice->number.' sudah lunas. Terima kasih.',
                 'status' => 'sent', 'sent_at' => now()->subDay(), 'attempts' => 1],
            );
        }

        Enquiry::firstOrCreate(
            ['phone' => '081200000099'],
            [
                'name' => 'Calon Member Contoh',
                'membership_package_id' => $packages[0]->id,
                'message' => 'Halo, paket pelajar masih ada?',
                'status' => 'new',
            ],
        );
    }
}
