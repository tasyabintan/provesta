<form method="GET" action="{{ url()->current() }}" class="filters" aria-label="Filter laporan">
    <label>Dari tanggal <input name="from" type="date" value="{{ $filters['from'] ?? '' }}"></label>
    <label>Sampai tanggal <input name="to" type="date" value="{{ $filters['to'] ?? '' }}"></label>
    <label>Unit <select name="unit_id"><option value="">Semua unit</option>
        @foreach($units as $unit)
        <option value="{{ $unit->id }}" @selected((string)($filters['unit_id'] ?? '') === (string)$unit->id)>{{ $unit->code }}</option>
        @endforeach
    </select></label>
    <button type="submit">Terapkan Filter</button>
    <a href="{{ url()->current() }}" style="padding:10px">Reset</a>
</form>
@if($errors->any())<div class="validation-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
