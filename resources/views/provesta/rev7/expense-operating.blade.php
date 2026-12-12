@if(auth()->user()->hasRole('Departemen Accounting'))

<section class="pm-panel">

    <div class="pm-header">
        <div>
            <h2>Catat Beban Operasional Kantor</h2>
            <p>Pengeluaran operasional yang tidak dibebankan pada HPP properti.</p>
        </div>
    </div>

    <div class="pm-body">

        <div class="pm-info">
            Beban operasional tidak memerlukan RAB pembangunan.
            Transaksi otomatis masuk Jurnal Umum dan Laporan Laba Rugi.
        </div>

        @if($errors->any())
            <div class="pm-alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST"
              action="{{ route('provesta.expenses.operating', ['tab' => 'operating']) }}">

            @csrf

            <input type="hidden" name="expense_tab" value="operating">

            <div class="pm-grid">

                <label class="pm-full">
                    Kategori Beban *

                    <select name="account_id" required>

                        <option value="">Pilih kategori beban</option>

                        @foreach($expenseAccounts as $account)

                            <option value="{{ $account->id }}"
                                @selected(old('account_id') == $account->id)>
                                {{ $account->code }} — {{ $account->name }}
                            </option>

                        @endforeach

                    </select>
                </label>

                <label>
                    Tanggal Transaksi *

                    <input type="date"
                           name="expense_date"
                           value="{{ old('expense_date', now()->toDateString()) }}"
                           max="{{ now()->toDateString() }}"
                           required>
                </label>

                <label>
                    Metode Pembayaran *

                    <select name="payment_method" required>

                        @foreach([
                            'tunai' => 'Tunai',
                            'transfer' => 'Transfer',
                            'kredit' => 'Kredit / Belum Dibayar',
                        ] as $value => $label)

                            <option value="{{ $value }}"
                                @selected(old('payment_method') === $value)>
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>
                </label>

                <label>
                    Nominal Pengeluaran (Rp) *

                    <input type="number"
                           name="amount"
                           min="0.01"
                           step="0.01"
                           value="{{ old('amount') }}"
                           required>
                </label>

                <label>
                    Referensi Bukti Transaksi *

                    <input name="reference_number"
                           maxlength="255"
                           value="{{ old('reference_number') }}"
                           required>
                </label>

                <label class="pm-full">
                    Keterangan *

                    <textarea name="description"
                              maxlength="2000"
                              required>{{ old('description') }}</textarea>
                </label>

            </div>

            <div class="pm-actions">

                <button type="submit"
                        class="pm-btn pm-btn-primary">
                    Simpan Beban &amp; Posting Jurnal
                </button>

            </div>

        </form>

    </div>

</section>

@endif

<section class="pm-panel">

    <div class="pm-header">
        <h2>Riwayat Beban Operasional Kantor</h2>
    </div>

    <div class="pm-body">

        <div class="tablewrap">

            <table>

                <thead>
                    <tr>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Jurnal</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($operatingExpenses as $expense)

                        <tr>

                            <td>{{ $expense->expense_number }}</td>

                            <td>{{ $expense->expense_date?->format('d/m/Y') }}</td>

                            <td>{{ $expense->account?->name }}</td>

                            <td>
                                {{ $expense->description }}

                                <div class="pm-reference">
                                    {{ $expense->reference_number }}
                                </div>
                            </td>

                            <td>{{ ucfirst($expense->payment_method) }}</td>

                            <td>
                                {{ \App\Support\DisplayMoney::idr(
                                    $expense->amount
                                ) }}
                            </td>

                            <td>

                                {{ $expense->journal?->journal_number ?? '-' }}

                                <div class="pm-reference">
                                    {{ $expense->journal?->status === 'posted'
                                        ? 'Posted'
                                        : 'Belum Posted' }}
                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" style="text-align:center">
                                Belum ada beban operasional kantor.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $operatingExpenses->links() }}

    </div>

</section>