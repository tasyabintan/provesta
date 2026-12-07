<?php

namespace App\Services;

use App\Models\Buyer;
use App\Models\AuditLog;
use App\Models\BuyerScreening;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScreeningService
{
    public function submit(User $actor, array $data): BuyerScreening
    {
        return DB::transaction(function () use ($actor, $data): BuyerScreening {
            $buyer = $actor->can('screenings.manage')
                ? Buyer::findOrFail($data['buyer_id'] ?? 0)
                : Buyer::where('user_id', $actor->id)->firstOrFail();
            if ($buyer->screenings()->whereIn('status', ['pending', 'approved'])->exists()) {
                throw ValidationException::withMessages(['buyer_id' => 'Sudah ada screening yang menunggu atau telah disetujui.']);
            }
            $screening = BuyerScreening::create([
                'buyer_id' => $buyer->id,
                'screening_date' => now()->toDateString(),
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);
            AuditLog::create(['user_id' => $actor->id, 'action' => 'screening.submitted', 'entity_type' => BuyerScreening::class, 'entity_id' => $screening->id, 'new_values' => ['status' => 'pending']]);
            return $screening;
        }, 3);
    }

    public function review(User $actor, BuyerScreening $screening, array $data): BuyerScreening
    {
        return DB::transaction(function () use ($actor, $screening, $data): BuyerScreening {
            $locked = BuyerScreening::query()->lockForUpdate()->findOrFail($screening->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Screening ini sudah diputuskan.']);
            }
            if ($data['status'] === 'approved') {
                $buyer = Buyer::query()->findOrFail($locked->buyer_id);
                $fields = ['name', 'nik', 'phone', 'gender', 'occupation', 'address', 'annual_income', 'marital_status', 'ktp_path', 'salary_slip_path'];
                $missing = array_values(array_filter($fields, static fn (string $field): bool => blank($buyer->{$field})));
                if ($missing) {
                    throw ValidationException::withMessages(['status' => 'Profil pembeli belum lengkap: '.implode(', ', $missing)]);
                }
                foreach ([$buyer->ktp_path, $buyer->salary_slip_path] as $path) {
                    if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                        throw ValidationException::withMessages(['status' => 'Dokumen KTP atau slip gaji tidak tersedia.']);
                    }
                }
            }
            $locked->update([
                'status' => $data['status'],
                'reviewed_by' => $actor->id,
                'notes' => $data['notes'] ?? $locked->notes,
            ]);
            AuditLog::create(['user_id' => $actor->id, 'action' => 'screening.reviewed', 'entity_type' => BuyerScreening::class, 'entity_id' => $locked->id, 'old_values' => ['status' => 'pending'], 'new_values' => ['status' => $data['status']]]);
            return $locked->refresh();
        }, 3);
    }
}
