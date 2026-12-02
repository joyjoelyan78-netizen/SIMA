@extends('layouts.app')
@section('title', 'Perubahan Absensi Siswa')
@section('content')
<h3 class="page-title mb-3">Riwayat Perubahan Absensi Siswa</h3>
<div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Waktu</th><th>Siswa</th><th>Kelas / Mapel</th><th>Tanggal</th><th>Perubahan</th><th>Oleh</th></tr></thead>
        <tbody>
        @forelse($items as $c)
            <tr><td>{{ $c->changed_at->format('d/m/Y H:i') }}</td><td>{{ $c->attendance->student->name }}</td>
                <td>{{ $c->attendance->schedule->schoolClass->name }} / {{ $c->attendance->schedule->subject->name }}</td>
                <td>{{ $c->attendance->date->format('d/m/Y') }}</td>
                <td>@include('partials.status-badge', ['s' => $c->old_status ?? 'draft']) → @include('partials.status-badge', ['s' => $c->new_status])</td><td>{{ $c->changer->name }}</td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-4">Belum ada perubahan.</td></tr>@endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
