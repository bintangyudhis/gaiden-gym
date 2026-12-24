<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Membership;
use App\Models\Trainer;
use App\Services\PersonalTrainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Day5PersonalTrainingTest extends TestCase
{
    use RefreshDatabase;

    private function activeMember(): Member
    {
        $member = Member::factory()->create();
        Membership::factory()->create(['member_id' => $member->id]);

        return $member;
    }

    public function test_book_session_and_trainer_conflict_rejected(): void
    {
        $service = app(PersonalTrainingService::class);
        $trainer = Trainer::factory()->create();
        $first = $this->activeMember();
        $second = $this->activeMember();
        $when = now()->addDay()->setTime(17, 0)->format('Y-m-d H:i');

        $session = $service->book($first, $trainer, $when, 60, 'Strength');
        $this->assertSame('Terjadwal', $session->statusLabel());
        $this->assertSame('18:00', $session->endsAt()->format('H:i'));

        // Trainer yang sama, jam tumpang tindih, member lain: ditolak.
        try {
            $service->book($second, $trainer, now()->addDay()->setTime(17, 30)->format('Y-m-d H:i'));
            $this->fail('Bentrok jadwal trainer harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        // Sesudah sesi pertama selesai jamnya, booking berikutnya boleh.
        $next = $service->book($second, $trainer, now()->addDay()->setTime(18, 0)->format('Y-m-d H:i'));
        $this->assertSame('scheduled', $next->status);
    }

    public function test_member_conflict_and_inactive_trainer_rejected(): void
    {
        $service = app(PersonalTrainingService::class);
        $member = $this->activeMember();
        $when = now()->addDay()->setTime(9, 0)->format('Y-m-d H:i');
        $service->book($member, Trainer::factory()->create(), $when);

        try {
            $service->book($member, Trainer::factory()->create(), $when);
            $this->fail('Bentrok jadwal member harus ditolak.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(InvalidArgumentException::class);
        $service->book($this->activeMember(), Trainer::factory()->create(['is_active' => false]),
            now()->addDays(2)->setTime(9, 0)->format('Y-m-d H:i'));
    }

    public function test_cancel_frees_slot_and_result_after_session(): void
    {
        $service = app(PersonalTrainingService::class);
        $trainer = Trainer::factory()->create();
        $member = $this->activeMember();
        $when = now()->addDay()->setTime(17, 0)->format('Y-m-d H:i');

        $session = $service->book($member, $trainer, $when);
        try {
            $service->markResult($session, true);
            $this->fail('Sesi belum berjalan tidak bisa ditandai selesai.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
        $service->cancel($session);
        $this->assertSame('cancelled', $session->refresh()->status);
        // Slot yang dibatalkan bisa dipesan lagi.
        $rebooked = $service->book($this->activeMember(), $trainer, $when);
        $rebooked->update(['scheduled_at' => now()->subHour()]);
        $service->markResult($rebooked, false);
        $this->assertSame('Tidak hadir', $rebooked->refresh()->statusLabel());
    }
}
