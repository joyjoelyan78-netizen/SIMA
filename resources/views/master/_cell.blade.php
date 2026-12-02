@php
    $v = $col instanceof \Closure ? $col($row) : data_get($row, $col);
@endphp
@if(is_bool($v) || (is_int($v) && in_array($col, ['is_active', 'is_bk'], true)))
    <span class="badge {{ $v ? 'bg-success' : 'bg-secondary' }}">{{ $v ? 'Ya' : 'Tidak' }}</span>
@elseif($v instanceof \Carbon\CarbonInterface)
    {{ $v->format($v->format('H:i:s') === '00:00:00' ? 'd/m/Y' : 'd/m/Y H:i') }}
@else
    {{ $v ?? '-' }}
@endif
