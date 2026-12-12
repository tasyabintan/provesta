@if(auth()->user()->hasRole('Departemen Accounting')
    && auth()->user()->can('realizations.manage'))

<section class="pm-panel">

    <div class="pm-header">
        <div>
            <h2>Catat Biaya Pembangunan</h2>
            <p>Tenaga kerja, transportasi, sewa alat, tanah, dan biaya pembangunan lainnya.</p>
        </div>
    </div>

    <div class="pm-body">

        <div class="pm-info">
            Biaya mengikuti komponen RAB. Harga aktual boleh berbeda.
            Transaksi otomatis masuk Realisasi Biaya dan jurnal.
            Jangan dicatat ulang pada menu Realisasi Biaya.
        </div>

        @if($errors->any())
            <div class="pm-alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST"
              id="construction-expense-form"
              action="{{ route('provesta.expenses.construction', ['tab' => 'construction']) }}">

            @csrf

            <input type="hidden" name="expense_tab" value="construction">

            <div class="pm-grid">

                <label class="pm-full">
                    RAB / Proyek Pembangunan *

                    <select name="budget_id" id="ce-budget" required>
                        <option value="">Pilih RAB approved</option>

                        @foreach($approvedBudgets as $budget)
                            @if($budget->details->contains(fn ($d) =>
                                $d->cost_type !== 'material'))

                                <option value="{{ $budget->id }}"
                                    @selected(old('budget_id') == $budget->id)>
                                    {{ $budget->budget_number }}
                                    — {{ $budget->project->project_name }}
                                </option>

                            @endif
                        @endforeach
                    </select>
                </label>

                <label class="pm-full">
                    Komponen Biaya RAB *

                    <select name="budget_detail_id"
                            id="ce-detail"
                            required>
                        <option value="">Pilih komponen biaya</option>
                    </select>

                    <small id="ce-budget-info"
                           class="pm-reference"></small>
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
                    Kuantitas Aktual *

                    <input type="number"
                           name="quantity"
                           id="ce-quantity"
                           min="0.001"
                           step="0.001"
                           value="{{ old('quantity', 1) }}"
                           required>
                </label>

                <label>
                    Harga Satuan Aktual (Rp) *

                    <input type="number"
                           name="unit_price"
                           id="ce-price"
                           min="0.01"
                           step="0.01"
                           value="{{ old('unit_price') }}"
                           required>
                </label>

                <label class="pm-full">
                    Referensi Bukti Transaksi *

                    <input name="reference_number"
                           maxlength="255"
                           value="{{ old('reference_number') }}"
                           placeholder="Nomor kuitansi / invoice"
                           required>
                </label>

                <label class="pm-full">
                    Keterangan

                    <textarea name="notes"
                              maxlength="2000">{{ old('notes') }}</textarea>
                </label>

                <label class="pm-full"
                       style="display:flex;align-items:center;gap:10px">

                    <input type="checkbox"
                           name="capitalization_confirmed"
                           value="1"
                           style="width:auto"
                           required>

                    Biaya ini berkaitan langsung dengan pembangunan
                    dan memenuhi kriteria kapitalisasi.
                </label>

            </div>

            <div class="pm-info"
                 id="ce-variance"
                 style="margin-top:18px">
                Pilih komponen biaya untuk melihat anggaran.
            </div>

            <div class="pm-total">
                <span>Total Pengeluaran</span>
                <strong id="ce-total">Rp0</strong>
            </div>

            <div class="pm-actions">

                <button type="submit"
                        class="pm-btn pm-btn-primary">
                    Simpan Pengeluaran &amp; Posting Jurnal
                </button>

            </div>

        </form>

    </div>

</section>

<script>
(function () {

    const data = {{ \Illuminate\Support\Js::from(
        $approvedBudgets->mapWithKeys(fn ($budget) => [
            $budget->id => $budget->details
                ->where('cost_type', '!=', 'material')
                ->values()
                ->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->item_label,
                    'unit' => $d->unit_label,
                    'allocation' => $d->allocation_label,
                    'quantity' => $d->quantity,
                    'price' => $d->unit_price,
                ]),
        ])
    ) }};

    const budget = document.getElementById('ce-budget');
    const detail = document.getElementById('ce-detail');
    const qty = document.getElementById('ce-quantity');
    const price = document.getElementById('ce-price');
    const info = document.getElementById('ce-budget-info');
    const variance = document.getElementById('ce-variance');
    const total = document.getElementById('ce-total');

    const money = value => 'Rp' + Number(value)
        .toLocaleString('id-ID', {
            maximumFractionDigits: 2
        });

    function selected() {

        return (data[budget.value] || [])
            .find(d => String(d.id) === detail.value);
    }

    function calculate() {

        const row = selected();

        const quantity = Number(qty.value || 0);
        const actualPrice = Number(price.value || 0);

        total.textContent = money(quantity * actualPrice);

        if (!row) {

            info.textContent = '';

            variance.textContent =
                'Pilih komponen biaya untuk melihat anggaran.';

            return;
        }

        info.textContent =
            'RAB: ' + row.quantity + ' ' + row.unit
            + ' × ' + money(row.price)
            + ' | ' + row.allocation;

        const delta =
            (actualPrice - Number(row.price)) * quantity;

        const label = delta > 0
            ? 'Over Budget (harga)'
            : delta < 0
                ? 'Under Budget (harga)'
                : 'Harga sesuai RAB';

        variance.textContent =
            label + ': ' + money(Math.abs(delta));

        if (quantity > Number(row.quantity)) {

            variance.textContent +=
                ' | Kuantitas transaksi melebihi RAB';
        }
    }

    function loadDetails(initial = '') {

        detail.replaceChildren(
            new Option('Pilih komponen biaya', '')
        );

        (data[budget.value] || []).forEach(d => {

            detail.add(new Option(
                d.name + ' (' + d.unit + ') — ' + d.allocation,
                String(d.id)
            ));
        });

        detail.value = String(initial || '');

        calculate();
    }

    budget.addEventListener('change', () => {

        price.value = '';

        loadDetails();
    });

    detail.addEventListener('change', () => {

        const row = selected();

        price.value = row ? row.price : '';

        calculate();
    });

    qty.addEventListener('input', calculate);

    price.addEventListener('input', calculate);

    loadDetails({{ \Illuminate\Support\Js::from(
        old('budget_detail_id', '')
    ) }});

})();
</script>

@endif

<section class="pm-panel">

    <div class="pm-header">
        <h2>Riwayat Biaya Pembangunan Nonmaterial</h2>
    </div>

    <div class="pm-body">

        <div class="tablewrap">

            <table>

                <thead>
                    <tr>
                        <th>Nomor Realisasi</th>
                        <th>Tanggal</th>
                        <th>Proyek</th>
                        <th>Komponen</th>
                        <th>Biaya Nonmaterial</th>
                        <th>Detail</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($constructionExpenses as $expense)

                        @php
                            $nonMaterial = $expense->details
                                ->where('cost_type', '!=', 'material');
                        @endphp

                        <tr>

                            <td>{{ $expense->realization_number }}</td>

                            <td>{{ $expense->realization_date?->format('d/m/Y') }}</td>

                            <td>{{ $expense->budget?->project?->project_name ?? '-' }}</td>

                            <td>{{ $nonMaterial->pluck('item_name')->implode(', ') }}</td>

                            <td>
                                {{ \App\Support\DisplayMoney::idr(
                                    $nonMaterial->sum('total_amount')
                                ) }}
                            </td>

                            <td>
                                <a class="pm-link"
                                   href="{{ route('provesta.rev7.realizations.show', $expense) }}">
                                    Lihat Detail
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" style="text-align:center">
                                Belum ada pengeluaran pembangunan nonmaterial.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $constructionExpenses->links() }}

    </div>

</section>