@php
    $exportParams = array_merge(
        ['kind' => $exportKind],
        array_intersect_key($filters ?? [], array_flip(['from','to','unit_id']))
    );
@endphp
<div style="display:flex;justify-content:flex-end;margin:-8px 0 18px">
    <a class="primary" href="{{ route('provesta.reports.export', $exportParams) }}" style="display:inline-block">
        &#8681; Export Excel (.xlsx)
    </a>
</div>
