<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AiEstimateHistory;
use App\Models\Budget;
use App\Models\BudgetDetail;
use App\Models\Buyer;
use App\Models\BuyerScreening;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Models\InstallmentSchedule;
use App\Models\Journal;
use App\Models\JournalDetail;
use App\Models\Material;
use App\Models\MaterialPurchase;
use App\Models\MaterialPurchaseDetail;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        DB::transaction(function (): void {
            $owner = User::updateOrCreate(['email' => 'owner@provesta.test'], ['name' => 'Owner PROVESTA', 'password' => Hash::make('ProvestaDemo!2026')]);
            $accounting = User::updateOrCreate(['email' => 'accounting@provesta.test'], ['name' => 'Staf Accounting PROVESTA', 'password' => Hash::make('ProvestaDemo!2026')]);
            $buyerUser = User::updateOrCreate(['email' => 'pembeli@provesta.test'], ['name' => 'Nadia Putri', 'password' => Hash::make('ProvestaDemo!2026')]);
            $owner->syncRoles(['Owner']);
            $accounting->syncRoles(['Departemen Accounting']);
            $buyerUser->syncRoles(['Pembeli']);

            $buyer = Buyer::updateOrCreate(['user_id' => $buyerUser->id], ['name' => 'Nadia Putri', 'nik' => '3273010101900001', 'phone' => '081200000001', 'email' => $buyerUser->email, 'gender' => 'perempuan', 'occupation' => 'Wiraswasta', 'address' => 'Bandung, Jawa Barat', 'status' => 'active']);
            $unit = Unit::updateOrCreate(['code' => 'UNIT-A01'], ['type' => 'Studio', 'location' => 'Bandung, Jawa Barat', 'sale_price' => '450000000.00', 'status' => 'reserved', 'description' => 'Unit contoh penjualan']);
            Unit::updateOrCreate(['code' => 'UNIT-A02'], ['type' => 'Studio', 'location' => 'Bandung, Jawa Barat', 'sale_price' => '475000000.00', 'status' => 'available']);
            Unit::updateOrCreate(['code' => 'UNIT-A03'], ['type' => 'Deluxe', 'location' => 'Bandung, Jawa Barat', 'sale_price' => '650000000.00', 'status' => 'sold']);
            BuyerScreening::updateOrCreate(['buyer_id' => $buyer->id, 'screening_date' => '2026-11-01'], ['reviewed_by' => $accounting->id, 'status' => 'approved', 'notes' => 'Hasil simulasi untuk pengujian']);
            $booking = \App\Models\Booking::updateOrCreate(['booking_number' => 'BOOK-2026-0001'], ['buyer_id' => $buyer->id, 'unit_id' => $unit->id, 'booking_date' => '2026-11-02', 'agreed_price' => '450000000.00', 'planned_dp' => '90000000.00', 'status' => 'confirmed']);
            $installment = InstallmentSchedule::updateOrCreate(['booking_id' => $booking->id, 'installment_number' => 1], ['created_by' => $accounting->id, 'due_date' => '2026-11-10', 'amount' => '90000000.00', 'status' => 'paid']);
            InstallmentSchedule::updateOrCreate(['booking_id' => $booking->id, 'installment_number' => 2], ['created_by' => $accounting->id, 'due_date' => '2026-12-10', 'amount' => '360000000.00', 'status' => 'unpaid']);
            $payment = Payment::updateOrCreate(['payment_number' => 'PAY-2026-0001'], ['payment_date' => '2026-11-09', 'amount' => '90000000.00', 'payment_type' => 'dp', 'payment_method' => 'transfer', 'reference_number' => 'DEMO-TRANSFER-001', 'status' => 'verified', 'verified_by' => $accounting->id, 'verified_at' => '2026-11-09 10:00:00']);
            PaymentAllocation::updateOrCreate(['payment_id' => $payment->id, 'booking_id' => $booking->id, 'installment_schedule_id' => $installment->id], ['allocated_amount' => '90000000.00']);
            $supplier = Supplier::updateOrCreate(['name' => 'CV Material Sejahtera'], ['phone' => '0227000000', 'address' => 'Bandung']);
            $material = Material::updateOrCreate(['name' => 'Semen Portland'], ['unit_name' => 'sak', 'reference_price' => '65000.00']);
            $purchase = MaterialPurchase::updateOrCreate(['purchase_number' => 'PUR-2026-0001'], ['supplier_id' => $supplier->id, 'recorded_by' => $accounting->id, 'purchase_date' => '2026-11-03', 'payment_method' => 'transfer', 'total_amount' => '6500000.00']);
            MaterialPurchaseDetail::updateOrCreate(['material_purchase_id' => $purchase->id, 'material_id' => $material->id], ['quantity' => '100.000', 'unit_price' => '65000.00', 'total_amount' => '6500000.00']);
            $budget = Budget::updateOrCreate(['budget_number' => 'RAB-2026-0001'], ['unit_id' => $unit->id, 'created_by' => $accounting->id, 'revision_number' => 1, 'status' => 'approved', 'approved_by' => $accounting->id, 'approved_at' => '2026-11-04 09:00:00', 'is_locked' => true, 'total_amount' => '13000000.00']);
            $budgetDetail = BudgetDetail::firstOrCreate(['budget_id' => $budget->id, 'material_id' => $material->id, 'work_component' => 'Pekerjaan struktur'], ['period' => '2026-11', 'quantity' => '200.000', 'unit_price' => '65000.00', 'total_amount' => '13000000.00']);
            AiEstimateHistory::firstOrCreate(['budget_id' => $budget->id, 'requested_by' => $accounting->id, 'status' => 'reviewed'], ['input_parameters' => ['unit' => 'UNIT-A01'], 'estimate_result' => ['material' => 'Semen Portland', 'quantity' => 200, 'unit_price' => 65000], 'reviewed_at' => '2026-11-04 08:00:00']);
            $realization = CostRealization::updateOrCreate(['realization_number' => 'REAL-2026-0001'], ['unit_id' => $unit->id, 'budget_id' => $budget->id, 'recorded_by' => $accounting->id, 'realization_date' => '2026-11-05', 'total_amount' => '6500000.00']);
            CostRealizationDetail::firstOrCreate(['cost_realization_id' => $realization->id, 'budget_detail_id' => $budgetDetail->id, 'material_id' => $material->id], ['quantity' => '100.000', 'unit_price' => '65000.00', 'total_amount' => '6500000.00']);
            $cash = Account::updateOrCreate(['code' => '1101'], ['name' => 'Kas dan Bank', 'type' => 'asset']);
            $advance = Account::updateOrCreate(['code' => '2101'], ['name' => 'Uang Muka Pelanggan', 'type' => 'liability']);
            $journal = Journal::updateOrCreate(['journal_number' => 'JRN-2026-0001'], ['journal_date' => '2026-11-09', 'source_type' => Payment::class, 'source_id' => $payment->id, 'status' => 'posted', 'created_by' => $accounting->id, 'posted_at' => '2026-11-09 10:00:00', 'description' => 'Penerimaan uang muka pembeli']);
            JournalDetail::updateOrCreate(['journal_id' => $journal->id, 'account_id' => $cash->id], ['debit' => '90000000.00', 'credit' => '0.00']);
            JournalDetail::updateOrCreate(['journal_id' => $journal->id, 'account_id' => $advance->id], ['debit' => '0.00', 'credit' => '90000000.00']);
        });
    }
}
