@extends('layouts.app')
@section('title', 'Kelas Saya')
@section('content')
<h3 class="page-title mb-1">Kelas Saya — {{ $classes->pluck('name')->implode(', ') }}</h3>
<p class="text-muted">Semester {{ $sem->label }}. Ringkasan kehadiran, nilai, dan poin pelanggaran siswa.</p>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>#</th><th>NIS</th><th>Nama</th><th>Kehadiran</th><th>Alfa</th><th>Rata-rata Nilai</th><th>Poin Pelanggaran</th><th></th></tr></thead>
    <tbody>
    @foreach($rows as $r)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $r->student->nis }}</td><td>{{ $r->student->name }}</td>
            <td>@if($r->attPct !== null)<span class="badge bg-{{ $r->attPct >= 90 ? 'success' : ($r->attPct >= 85 ? 'warning text-dark' : 'danger') }}">{{ $r->attPct }}%</span>@else - @endif</td>
            <td>{{ $r->alfa }}</td><td>{{ $r->avg ?? '-' }}</td><td>{{ $r->viol }}</td>
            <td class="text-end text-nowrap"><a href="{{ route('nilai.siswa', $r->student) }}" class="btn btn-sm btn-outline-primary">Nilai</a>
                <a href="{{ route('pelanggaran.siswa', $r->student) }}" class="btn btn-sm btn-outline-secondary">Pelanggaran</a></td></tr>
    @endforeach
    </tbody></table></div></div></div>
@endsection
