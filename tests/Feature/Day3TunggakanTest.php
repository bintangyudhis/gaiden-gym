<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Member;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day3TunggakanTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_unpaid_past_due_invoices_are_overdue(): void
    {
        $late = Invoice::factory()->create([
            'status' => 'unpaid', 'due_date' => now()->subDays(5)->toDateString(),
        ]);
        $paidLate = Invoice::factory()->create([
            'status' => 'paid', 'due_date' => now()->subDays(5)->toDateString(), 'paid_at' => now(),
        ]);
        $notYet = Invoice::factory()->create([
            'status' => 'unpaid', 'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $this->assertTrue($late->isOverdue());
        $this->assertSame(5, $late->daysOverdue());
        $this->assertSame('Lewat jatuh tempo', $late->statusLabel());
        $this->assertFalse($paidLate->isOverdue());
        $this->assertSame('Lunas', $paidLate->statusLabel());
        $this->assertFalse($notYet->isOverdue());
        $this->assertSame(1, Invoice::query()->overdue()->count());
    }

    public function test_overdue_list_filters_by_minimum_days_and_sorts_oldest_first(): void
    {
        $member = Member::factory()->create();
        Invoice::factory()->create([
            'member_id' => $member->id, 'amount' => 100000,
            'due_date' => now()->subDays(3)->toDateString(),
        ]);
        Invoice::factory()->create([
            'member_id' => $member->id, 'amount' => 200000,
            'due_date' => now()->subDays(10)->toDateString(),
        ]);

        $service = app(ReportService::class);
        $all = $service->overdueInvoices();
        $this->assertCount(2, $all);
        $this->assertSame(200000, $all->first()->amount);
        $this->assertCount(1, $service->overdueInvoices(7));

        $summary = $service->monthlySummary();
        $this->assertSame(300000, $summary['overdue_total']);
        $this->assertSame(2, $summary['overdue_count']);
    }

    public function test_tunggakan_command_lists_overdue_and_rejects_bad_option(): void
    {
        Invoice::factory()->create(['due_date' => now()->subDays(4)->toDateString()]);

        $this->artisan('gym:tunggakan')
            ->expectsOutputToContain('terlambat 4 hari')
            ->expectsOutputToContain('1 invoice lewat jatuh tempo')
            ->assertSuccessful();
        $this->artisan('gym:tunggakan', ['--hari' => 0])->assertFailed();
        $this->artisan('gym:tunggakan', ['--hari' => 30])
            ->expectsOutputToContain('Tidak ada invoice lewat jatuh tempo.')
            ->assertSuccessful();
    }

    public function test_member_invoice_api_marks_overdue(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $user->id]);
        Invoice::factory()->create([
            'member_id' => $member->id,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);
        Invoice::factory()->create(['due_date' => now()->subDays(9)->toDateString()]);

        $this->getJson('/api/v1/me/invoices')->assertUnauthorized();
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_overdue', true)
            ->assertJsonPath('data.0.days_overdue', 2)
            ->assertJsonPath('data.0.status_label', 'Lewat jatuh tempo');
    }
}
