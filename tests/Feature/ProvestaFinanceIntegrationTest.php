<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Booking;
use App\Models\CostRealization;
use App\Models\InstallmentSchedule;
use App\Models\Journal;
use App\Models\Material;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ProvestaFinanceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');
        if ($database !== 'provesta_testing') {
            throw new RuntimeException('Pengujian dihentikan: DB_DATABASE wajib provesta_testing.');
        }

        parent::setUp();

        if (config('database.connections.'.config('database.default').'.database') !== 'provesta_testing') {
            throw new RuntimeException('Pengujian dihentikan: koneksi aktif tidak menggunakan provesta_testing.');
        }

        $this->seed();
    }

    private function accounting(): User
    {
        return User::query()->where('email', 'accounting@provesta.test')->firstOrFail();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'owner@provesta.test')->firstOrFail();
    }

    private function buyer(): User
    {
        return User::query()->where('email', 'pembeli@provesta.test')->firstOrFail();
    }

    public function test_owner_cannot_create_budget(): void
    {
        $unit = Unit::query()->where('code', 'UNIT-A02')->firstOrFail();
        $before = Budget::query()->count();

        $this->actingAs($this->owner())
            ->postJson('/management/budgets', ['unit_id' => $unit->id])
            ->assertForbidden();

        $this->assertSame($before, Budget::query()->count());
    }

    public function test_buyer_cannot_view_financial_budget(): void
    {
        $budget = Budget::query()->firstOrFail();

        $this->actingAs($this->buyer())
            ->getJson('/management/budgets/'.$budget->id)
            ->assertForbidden();
    }

    public function test_approved_budget_is_locked_against_detail_changes(): void
    {
        $unit = Unit::query()->where('code', 'UNIT-A02')->firstOrFail();
        $material = Material::query()->firstOrFail();
        $this->actingAs($this->accounting());

        $created = $this->postJson('/management/budgets', ['unit_id' => $unit->id])
            ->assertCreated()->json();
        $budgetId = $created['id'];

        $payload = [
            'material_id' => $material->id,
            'work_component' => 'Pekerjaan konstruksi uji',
            'quantity' => '2.000',
            'unit_price' => '50000.00',
        ];

        $this->postJson('/management/budgets/'.$budgetId.'/details', $payload)->assertCreated();
        $this->patchJson('/management/budgets/'.$budgetId.'/submit')->assertOk();
        $this->patchJson('/management/budgets/'.$budgetId.'/approve')->assertOk();

        $budget = Budget::query()->findOrFail($budgetId);
        $this->assertSame('approved', $budget->status);
        $this->assertTrue($budget->is_locked);
        $this->assertSame('100000.00', (string) $budget->total_amount);

        $this->postJson('/management/budgets/'.$budgetId.'/details', $payload)
            ->assertUnprocessable();
        $this->assertSame(1, $budget->details()->count());
    }

    public function test_verified_payment_cannot_be_verified_again(): void
    {
        $payment = Payment::query()->where('payment_number', 'PAY-2026-0001')->firstOrFail();
        $before = Journal::query()->count();

        $this->actingAs($this->accounting())
            ->patchJson('/payments/'.$payment->id.'/verify')
            ->assertUnprocessable();

        $this->assertSame($before, Journal::query()->count());
    }

    public function test_new_payment_posts_one_balanced_journal_and_cannot_repeat(): void
    {
        $booking = Booking::query()->where('booking_number', 'BOOK-2026-0001')->firstOrFail();
        $schedule = InstallmentSchedule::query()
            ->where('booking_id', $booking->id)
            ->where('installment_number', 2)->firstOrFail();
        $this->actingAs($this->accounting());

        $created = $this->postJson('/payments', [
            'booking_id' => $booking->id,
            'installment_schedule_id' => $schedule->id,
            'payment_date' => '2026-11-23',
            'amount' => '120000000.00',
            'payment_type' => 'installment',
            'payment_method' => 'transfer',
            'reference_number' => 'TEST-UNIQUE-2026-001',
        ])->assertCreated()->json();

        $payment = Payment::query()->findOrFail($created['id']);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(0, Journal::query()
            ->where('source_type', Payment::class)->where('source_id', $payment->id)->count());

        $this->patchJson('/payments/'.$payment->id.'/verify')->assertOk();
        $payment->refresh();
        $this->assertSame('verified', $payment->status);

        $journal = Journal::query()->where('source_type', Payment::class)
            ->where('source_id', $payment->id)->firstOrFail();
        $this->assertSame('posted', $journal->status);
        $details = $journal->details()->get();
        $this->assertCount(2, $details);

        $debit = $details->sum(fn ($line): int => DecimalAmount::cents((string) $line->debit));
        $credit = $details->sum(fn ($line): int => DecimalAmount::cents((string) $line->credit));
        $this->assertSame(12000000000, $debit);
        $this->assertSame($debit, $credit);

        $this->patchJson('/payments/'.$payment->id.'/verify')->assertUnprocessable();
        $this->assertSame(1, Journal::query()
            ->where('source_type', Payment::class)->where('source_id', $payment->id)->count());
    }

    public function test_draft_budget_cannot_receive_realization(): void
    {
        $unit = Unit::query()->where('code', 'UNIT-A02')->firstOrFail();
        $this->actingAs($this->accounting());
        $budgetId = $this->postJson('/management/budgets', ['unit_id' => $unit->id])
            ->assertCreated()->json('id');
        $sourceDetail = Budget::query()->where('status', 'approved')->firstOrFail()
            ->details()->firstOrFail();
        $before = CostRealization::query()->count();

        $this->postJson('/management/realizations', [
            'budget_id' => $budgetId,
            'realization_date' => '2026-11-23',
            'details' => [[
                'budget_detail_id' => $sourceDetail->id,
                'quantity' => '1.000',
                'unit_price' => '50000.00',
            ]],
        ])->assertUnprocessable();

        $this->assertSame($before, CostRealization::query()->count());
    }
}
