@extends('layouts.app')
@section('title', 'Detail Konseling')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title mb-0">Catatan Konseling</h3>
    <div>@can('update', $item)<a href="{{ route('konseling.edit', $item) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>@endcan
    <a href="{{ route('konseling.index') }}" class="btn btn-outline-secondary">Kembali</a></div></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="card-body"><dl class="row mb-0">
    <dt class="col-sm-3">Siswa</dt><dd class="col-sm-9">{{ $item->student->name }} ({{ $item->student->nis }})</dd>
    <dt class="col-sm-3">Tanggal</dt><dd class="col-sm-9">{{ $item->date->format('d/m/Y') }}</dd>
    <dt class="col-sm-3">Konselor</dt><dd class="col-sm-9">{{ $item->counselor->name }}</dd>
    <dt class="col-sm-3">Jenis Masalah</dt><dd class="col-sm-9">{{ $item->issue_type }}</dd>
    <dt class="col-sm-3">Status</dt><dd class="col-sm-9">@include('partials.status-badge', ['s' => $item->status])</dd>
    <dt class="col-sm-3">Ringkasan</dt><dd class="col-sm-9">{!! nl2br(e($item->summary)) !!}</dd>
    <dt class="col-sm-3">Tindak Lanjut</dt><dd class="col-sm-9">{!! nl2br(e($item->follow_up ?? '-')) !!}</dd>
    <dt class="col-sm-3">Rekomendasi</dt><dd class="col-sm-9">{!! nl2br(e($item->recommendation ?? '-')) !!}</dd>
    @if($showSecret)<dt class="col-sm-3 text-danger">Catatan Rahasia</dt><dd class="col-sm-9 border-start border-danger ps-3">{!! nl2br(e($item->confidential_notes ?? '-')) !!}</dd>@endif
</dl></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header">Riwayat Konseling Siswa</div><ul class="list-group list-group-flush">
    @forelse($history as $h)<li class="list-group-item"><a href="{{ route('konseling.show', $h) }}">{{ $h->date->format('d/m/Y') }} — {{ $h->issue_type }}</a> @include('partials.status-badge', ['s' => $h->status])</li>
    @empty<li class="list-group-item text-muted">Tidak ada riwayat lain.</li>@endforelse</ul></div></div></div>
@endsection
