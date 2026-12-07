<?php

namespace Tests\Feature;

use App\Jobs\GenerateRabEstimate;
use App\Models\AiEstimateHistory;
use App\Models\Budget;
use App\Models\Material;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class RabAiQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');
        if ($database !== 'provesta_testing') {
            throw new RuntimeException('Test dihentikan: DB_DATABASE harus provesta_testing.');
        }

        parent::setUp();

        if (config('database.connections.'.config('database.default').'.database') !== 'provesta_testing') {
            throw new RuntimeException('Test dihentikan: database aktif bukan provesta_testing.');
        }

        $this->seed();
    }

    private function newDraft(): Budget
    {
        $unit = Unit::query()->where('code', 'UNIT-A02')->firstOrFail();
        $actor = User::query()->where('email', 'accounting@provesta.test')->firstOrFail();
        return app(\App\Services\BudgetService::class)->create($actor, [
            'unit_id' => $unit->id,
            'notes' => 'RAB test queue',
        ]);
    }

    public function test_request_queues_estimate_without_calling_external_api(): void
    {
        Queue::fake();
        Http::fake();
        $budget = $this->newDraft();
        $actor = User::query()->where('email', 'accounting@provesta.test')->firstOrFail();
        $material = Material::query()->firstOrFail();

        $response = $this->actingAs($actor)->postJson('/management/budgets/'.$budget->id.'/ai-estimates', [
            'context' => 'Estimasi pekerjaan struktur dan kebutuhan material unit',
            'material_ids' => [$material->id],
        ]);

        $response->assertStatus(202)->assertJsonPath('status', 'pending');
        $this->assertDatabaseHas('ai_estimate_histories', [
            'id' => $response->json('id'),
            'budget_id' => $budget->id,
            'status' => 'pending',
        ]);
        Queue::assertPushed(GenerateRabEstimate::class, 1);
        Http::assertNothingSent();
    }

    public function test_job_fails_safely_if_ai_is_not_configured(): void
    {
        $budget = $this->newDraft();
        $actor = User::query()->where('email', 'accounting@provesta.test')->firstOrFail();
        config()->set('services.provesta_rab_ai', [
            'key' => '', 'endpoint' => '', 'model' => '',
        ]);

        $history = AiEstimateHistory::create([
            'budget_id' => $budget->id,
            'requested_by' => $actor->id,
            'status' => 'pending',
            'input_parameters' => [
                'context' => 'Estimasi struktur unit pembangunan',
                'material_ids' => [Material::query()->firstOrFail()->id],
            ],
        ]);

        app(\App\Services\AiBudgetService::class)->process($history->id);
        $this->assertSame('failed', $history->refresh()->status);
        $this->assertNull($history->estimate_result);
        $this->assertSame('0', (string) $budget->details()->count());
    }
}
