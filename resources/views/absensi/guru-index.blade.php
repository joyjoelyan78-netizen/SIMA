@extends('layouts.app')
@section('title', 'Jadwal & Absensi Saya')
@section('content')
<h3 class="page-title mb-1">Jadwal & Absensi Saya</h3>
<p class="text-muted">Hari ini: {{ $today->translatedFormat('l, d F Y') }}. Absensi datang, konfirmasi mulai, dan konfirmasi selesai mengajar dicatat terpisah.</p>
<div class="card mb-3"><div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Hari</th><th>Jam</th><th>Kelas</th><th>Mapel</th><th>Datang (GPS)</th><th>Mulai</th><th>Selesai</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($schedules as $s)
                @php($isToday = $s->day_of_week === $todayDow)
                @php($a = $att->get($s->id))
                @php($c = $conf->get($s->id))
                @php($attendanceDeadline = \Carbon\Carbon::parse($today->toDateString().' '.$s->start_time)->addMinutes(31))
                @php($attendanceOpen = now()->lt($attendanceDeadline))
                <tr class="{{ $isToday ? '' : 'text-muted' }}">
                    <td>{{ $s->day_name }} @if($isToday)<span class="badge bg-primary">Hari ini</span>@endif</td>
                    <td>{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</td>
                    <td>{{ $s->schoolClass->name }}</td><td>{{ $s->subject->name }}</td>
                    <td>@if($a) @include('partials.status-badge', ['s' => $a->status]) <small>{{ $a->checked_in_at?->format('H:i') ?? 'Manual' }}</small> @else <span class="text-muted">—</span> @endif</td>
                    <td>{{ $c?->started_at?->format('H:i') ?? '—' }}</td>
                    <td>{{ $c?->finished_at?->format('H:i') ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        @if($isToday)
                            @if(! $a)
                                @if($attendanceOpen)
                                    <a href="{{ route('absensi-guru.create', $s) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-geo-alt"></i> Absen Datang
                                    </a>
                                @else
                                    <span class="badge bg-danger">Waktu Absen Berakhir</span>
                                @endif
                            @elseif(! $c)
                                <form class="d-inline" method="POST" action="{{ route('absensi-guru.mulai', $s) }}">@csrf<button class="btn btn-sm btn-success"><i class="bi bi-play-fill"></i> Mulai Mengajar</button></form>
                            @elseif(! $c->finished_at)
                                <form class="d-inline" method="POST" action="{{ route('absensi-guru.selesai', $s) }}">@csrf<button class="btn btn-sm btn-warning"><i class="bi bi-stop-fill"></i> Selesai Mengajar</button></form>
                            @else <span class="badge bg-success">Lengkap</span> @endif
                            <a href="{{ route('absensi-siswa.form', $s) }}" class="btn btn-sm btn-outline-primary" title="Absensi siswa"><i class="bi bi-clipboard-check"></i></a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada jadwal mengajar pada semester aktif.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div></div>
@endsection
