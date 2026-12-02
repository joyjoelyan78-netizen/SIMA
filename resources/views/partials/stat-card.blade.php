@php
    $tone = $tone ?? 'blue';
    $cols = $cols ?? 'col-6 col-xl-3';
@endphp
<div class="{{ $cols }}">
    <div class="card stat-card tone-{{ $tone }} h-100"><div class="card-body">
        <div class="icon"><i class="bi {{ $icon }}"></i></div>
        <div class="stat-body">
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value">{{ $value }}</div>
            @isset($sub)<div class="stat-sub">{{ $sub }}</div>@endisset
        </div>
    </div></div>
</div>
