<?php

namespace App\Services;

use App\Jobs\GenerateRabEstimate;
use App\Models\AiEstimateHistory;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Material;
use App\Models\User;
use App\Support\BudgetMath;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AiBudgetService
{
    public function estimate(User $actor, Budget $budget, array $parameters): AiEstimateHistory
    {
        $materialIds = array_values(array_unique($parameters['material_ids']));
        $allowed = Material::query()->whereIn('id', $materialIds)->get();
        if ($allowed->count() !== count($materialIds)) {
            throw ValidationException::withMessages(['material_ids' => 'Material tidak tersedia.']);
        }

        $history = DB::transaction(function () use ($actor, $budget, $parameters): AiEstimateHistory {
            $budget = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            app(BudgetService::class)->assertEditable($budget);

            $history = AiEstimateHistory::create([
                'budget_id' => $budget->id,
                'requested_by' => $actor->id,
                'status' => 'pending',
                'input_parameters' => $parameters,
            ]);

            $this->audit($history, 'pending');

            return $history;
        }, 3);

        try {
            GenerateRabEstimate::dispatch($history->id)->onQueue('rab-ai');
        } catch (Throwable $exception) {
            report($exception);
            $history->update([
                'status' => 'failed',
                'error_message' => 'Antrean AI tidak dapat menerima permintaan. Hubungi pengelola aplikasi.',
            ]);
            $this->audit($history, 'failed');
        }

        return $history->refresh();
    }

    public function process(int $historyId): void
    {
        $history = AiEstimateHistory::query()->findOrFail($historyId);
        $claimed = AiEstimateHistory::query()
            ->whereKey($historyId)->where('status', 'pending')
            ->update(['status' => 'processing']);

        if ($claimed !== 1) {
            return;
        }

        try {
            $history->refresh();
            $budget = Budget::query()->findOrFail($history->budget_id);
            app(BudgetService::class)->assertEditable($budget);
            $parameters = $history->input_parameters;
            if (!is_array($parameters) || !is_string($parameters['context'] ?? null) || !is_array($parameters['material_ids'] ?? null)) {
                throw new RuntimeException('Parameter estimasi tidak valid.');
            }

            $materials = Material::query()->whereIn('id', $parameters['material_ids'])->get();
            if ($materials->count() !== count(array_unique($parameters['material_ids']))) {
                throw new RuntimeException('Daftar material sudah berubah.');
            }

            $key = (string) config('services.provesta_rab_ai.key', '');
            $endpoint = (string) config('services.provesta_rab_ai.endpoint', '');
            $model = (string) config('services.provesta_rab_ai.model', '');
            if ($key === '' || $endpoint === '' || $model === '' || !filter_var($endpoint, FILTER_VALIDATE_URL) || parse_url($endpoint, PHP_URL_SCHEME) !== 'https') {
                throw new RuntimeException('Konfigurasi AI RAB tidak lengkap atau endpoint tidak aman.');
            }

            $catalog = $materials->map(fn (Material $material): array => [
                'material_id' => $material->id,
                'name' => $material->name,
                'unit' => $material->unit_name,
                'reference_price_idr' => $material->reference_price,
            ])->values()->all();

            $response = Http::withToken($key)->acceptJson()->timeout(25)->post($endpoint, [
                'model' => $model,
                'temperature' => 0,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Anda hanya memberi USULAN estimasi RAB, bukan RAB final. Kembalikan JSON object dengan items array; tiap item hanya berisi material_id integer dari katalog, work_component string, quantity string desimal maksimal 3 pecahan, unit_price string IDR maksimal 2 pecahan. Jangan buat estimasi di luar katalog.'],
                    ['role' => 'user', 'content' => json_encode(['unit_id' => $budget->unit_id, 'context' => $parameters['context'], 'materials' => $catalog], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
                ],
            ]);
            $response->throw();
            $content = $response->json('choices.0.message.content');
            if (!is_string($content)) {
                throw new RuntimeException('Respons AI tidak berisi konten JSON.');
            }
            $parsed = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($parsed) || !isset($parsed['items']) || !is_array($parsed['items']) || count($parsed['items']) < 1 || count($parsed['items']) > 30) {
                throw new RuntimeException('Daftar komponen estimasi tidak valid.');
            }

            $permittedIds = $materials->pluck('id')->all();
            $lines = [];
            foreach ($parsed['items'] as $item) {
                if (!is_array($item) || !is_int($item['material_id'] ?? null) || !in_array($item['material_id'], $permittedIds, true)
                    || !is_string($item['quantity'] ?? null) || !is_string($item['unit_price'] ?? null)
                    || !is_string($item['work_component'] ?? null) || trim($item['work_component']) === ''
                    || mb_strlen($item['work_component']) > 255) {
                    throw new RuntimeException('Komponen estimasi AI mengandung data tidak valid.');
                }
                $cents = BudgetMath::lineCents($item['quantity'], $item['unit_price']);
                if ($cents <= 0) {
                    throw new RuntimeException('Total estimasi harus positif.');
                }
                $lines[] = [
                    'material_id' => $item['material_id'],
                    'work_component' => $item['work_component'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => DecimalAmount::format($cents),
                ];
            }
            BudgetMath::sumCents($lines);

            DB::transaction(function () use ($historyId, $lines): void {
                $history = AiEstimateHistory::query()->lockForUpdate()->findOrFail($historyId);
                if ($history->status !== 'processing') {
                    return;
                }
                $budget = Budget::query()->lockForUpdate()->findOrFail($history->budget_id);
                app(BudgetService::class)->assertEditable($budget);
                $history->update(['status' => 'completed', 'estimate_result' => ['items' => $lines], 'error_message' => null]);
                $this->audit($history, 'completed');
            }, 3);
        } catch (Throwable $exception) {
            report($exception);
            $history = AiEstimateHistory::query()->find($historyId);
            if ($history && $history->status === 'processing') {
                $history->update([
                    'status' => 'failed',
                    'error_message' => 'Estimasi gagal atau tidak valid. Hubungi pengelola dan periksa log server.',
                ]);
                $this->audit($history, 'failed');
            }
        }
    }

    public function review(User $actor, AiEstimateHistory $history): AiEstimateHistory
    {
        return DB::transaction(function () use ($actor, $history): AiEstimateHistory {
            $budget = Budget::query()->lockForUpdate()->findOrFail($history->budget_id);
            app(BudgetService::class)->assertEditable($budget);
            $history = AiEstimateHistory::query()->lockForUpdate()->findOrFail($history->id);
            if ($history->status !== 'completed') {
                throw ValidationException::withMessages(['estimate' => 'Hanya estimasi berhasil yang dapat ditinjau.']);
            }
            $history->update(['status' => 'reviewed', 'reviewed_at' => now()]);
            $this->audit($history, 'reviewed', $actor->id);
            return $history;
        }, 3);
    }

    private function audit(AiEstimateHistory $history, string $status, ?int $actorId = null): void
    {
        AuditLog::create([
            'user_id' => $actorId ?? $history->requested_by,
            'action' => 'budget.ai_estimate.'.$status,
            'entity_type' => AiEstimateHistory::class,
            'entity_id' => $history->id,
            'new_values' => ['budget_id' => $history->budget_id, 'status' => $status],
        ]);
    }
}
