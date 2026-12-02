@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h3 class="page-title mb-3">Dashboard Guru BK</h3>
<div class="row g-3 mb-3">
    @include('partials.stat-card', ['icon' => 'bi-chat-heart', 'label' => 'Total Kasus', 'value' => $total, 'tone' => 'navy'])
    @include('partials.stat-card', ['icon' => 'bi-hourglass-split', 'label' => 'Kasus Baru', 'value' => $status['baru'] ?? 0, 'tone' => 'orange'])
    @include('partials.stat-card', ['icon' => 'bi-arrow-repeat', 'label' => 'Dalam Proses', 'value' => $status['proses'] ?? 0, 'tone' => 'blue'])
    @include('partials.stat-card', ['icon' => 'bi-check-circle', 'label' => 'Selesai', 'value' => $status['selesai'] ?? 0, 'tone' => 'green'])
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Tindak Lanjut Diperlukan</div><ul class="list-group list-group-flush">
        @forelse($followUps as $f)<li class="list-group-item d-flex justify-content-between small"><a href="{{ route('konseling.show', $f) }}">{{ $f->student->name }} — {{ $f->issue_type }}</a>@include('partials.status-badge', ['s' => $f->status])</li>
        @empty<li class="list-group-item text-muted">Tidak ada tindak lanjut.</li>@endforelse</ul></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Siswa Skor Risiko Tertinggi (SPK)</div><ul class="list-group list-group-flush">
        @forelse($risky as $r)<li class="list-group-item d-flex justify-content-between small"><a href="{{ route('spk.hasil', $r) }}">#{{ $r->rank }} {{ $r->alternative->label }}</a><span class="text-muted">V {{ number_format($r->preference, 3) }}</span></li>
        @empty<li class="list-group-item text-muted">Belum ada perhitungan SPK konseling. <a href="{{ route('spk.index') }}">Buka SPK</a></li>@endforelse</ul>
        @if($run)<div class="card-footer small"><a href="{{ route('spk.run', $run) }}">Lihat hasil lengkap (run #{{ $run->run_number }}) →</a></div>@endif</div></div>
</div>
<div class="card mt-3"><div class="card-header">Riwayat Konseling Terbaru</div><ul class="list-group list-group-flush">
    @forelse($recent as $c)<li class="list-group-item small">{{ $c->date->format('d/m/Y') }} — {{ $c->student->name }} ({{ $c->issue_type }})</li>@empty<li class="list-group-item text-muted">Belum ada.</li>@endforelse</ul></div>
@endsection
