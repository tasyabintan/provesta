<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Journal;
use App\Models\OperatingExpense;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OperatingExpenseService
{
    public function store(
        User $actor,
        array $input
    ): OperatingExpense
    {
        abort_unless(
            $actor->hasRole('Departemen Accounting'),
            403
        );

        $data = Validator::make($input, [

            'account_id' => ['required', 'integer'],

            'expense_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^(0|[1-9][0-9]{0,13})(\.[0-9]{1,2})?$/',
            ],

            'payment_method' => [
                'required',
                Rule::in(['tunai', 'transfer', 'kredit']),
            ],

            'reference_number' => [
                'required', 'string', 'max:255',
            ],

            'description' => [
                'required', 'string', 'max:2000',
            ],

        ])->validate();

        return DB::transaction(function () use ($actor, $data) {

            $expenseAccount = Account::query()
                ->whereIn(
                    'code',
                    OperatingExpense::ACCOUNT_CODES
                )
                ->where('type', 'expense')
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($data['account_id']);

            $isCredit =
                $data['payment_method'] === 'kredit';

            $creditAccount = Account::query()
                ->where(
                    'code',
                    $isCredit ? '2102' : '1101'
                )
                ->where(
                    'type',
                    $isCredit ? 'liability' : 'asset'
                )
                ->where('is_active', true)
                ->firstOrFail();

            $amount = DecimalAmount::format(
                DecimalAmount::cents(
                    (string) $data['amount']
                )
            );

            $reference = trim($data['reference_number']);

            if ($reference === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'reference_number' =>
                        'Referensi bukti transaksi wajib diisi.',
                ]);
            }

            $duplicate = OperatingExpense::query()
                ->where('account_id', $expenseAccount->id)
                ->where('reference_number', $reference)
                ->whereDate('expense_date', $data['expense_date'])
                ->where('amount', $amount)
                ->lockForUpdate()
                ->first();

            if ($duplicate) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'reference_number' =>
                        'Beban operasional identik sudah tercatat.',
                ]);
            }

            $data['reference_number'] = $reference;

            $expense = OperatingExpense::create([

                'expense_number' => 'TMP-'.Str::uuid(),

                'expense_date' => $data['expense_date'],

                'account_id' => $expenseAccount->id,

                'amount' => $amount,

                'payment_method' => $data['payment_method'],

                'reference_number' => $data['reference_number'],

                'description' => $data['description'],

                'recorded_by' => $actor->id,
            ]);

            $expense->update([
                'expense_number' => sprintf(
                    'BO-%s-%06d',
                    now()->format('Y'),
                    $expense->id
                ),
            ]);

            $journal = Journal::create([

                'journal_number' => 'TMP-'.Str::uuid(),

                'journal_date' => $expense->expense_date,

                'source_type' => OperatingExpense::class,

                'source_id' => $expense->id,

                'status' => 'posted',

                'description' =>
                    $expense->expense_number.' - '.
                    $expense->description,

                'created_by' => $actor->id,

                'posted_at' => now(),
            ]);

            $journal->update([
                'journal_number' => sprintf(
                    'JRN-%s-%06d',
                    now()->format('Y'),
                    $journal->id
                ),
            ]);

            $journal->details()->create([

                'account_id' => $expenseAccount->id,

                'debit' => $amount,

                'credit' => '0.00',

                'description' => $expense->description,
            ]);

            $journal->details()->create([

                'account_id' => $creditAccount->id,

                'debit' => '0.00',

                'credit' => $amount,

                'description' => $isCredit
                    ? 'Utang beban operasional'
                    : 'Pembayaran beban operasional',
            ]);

            AuditLog::create([

                'user_id' => $actor->id,

                'action' => 'operating_expense.created',

                'entity_type' => OperatingExpense::class,

                'entity_id' => $expense->id,

                'old_values' => null,

                'new_values' => [
                    'expense' => $expense->toArray(),
                    'journal_id' => $journal->id,
                ],
            ]);

            return $expense->load([
                'account',
                'journal.details.account',
            ]);

        }, 3);
    }
}