@extends('layouts.app')
@section('title', 'Rekap Absensi Siswa')
@section('content')
<h3 class="page-title mb-3">Rekap Absensi Siswa</h3>
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2">
        <div class="col-md-2"><label class="form-label small">Periode</label><select name="period" class="form-select">@foreach(['harian' => 'Harian','mingguan' => 'Mingguan','bulanan' => 'Bulanan','semester' => 'Semester'] as $k => $l)<option value="{{ $k }}" @selected($period === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Tanggal acuan</label><input type="date" name="date" value="{{ $ref->toDateString() }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small">Kelompokkan per</label><select name="group" class="form-select">@foreach(['siswa' => 'Siswa','kelas' => 'Kelas','mapel' => 'Mata Pelajaran'] as $k => $l)<option value="{{ $k }}" @selected($group === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Kelas</label><select name="class_id" class="form-select"><option value="">Semua</option>@foreach($classes as $id => $n)<option value="{{ $id }}" @selected(request('class_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Mapel</label><select name="subject_id" class="form-select"><option value="">Semua</option>@foreach($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><i class="bi bi-bar-chart"></i> Tampilkan</button></div>
    </form>
</div></div>
<div class="card"><div class="card-header">Periode {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</div><div class="card-body">
    <div class="table-responsive"><table class="table table-sm table-hover align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Nama</th>@if($group === 'siswa')<th>Kelas</th>@endif<th>Hadir</th><th>Sakit</th><th>Izin</th><th>Alfa</th><th>Terlambat</th><th>Total</th><th>% Hadir</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $r->code }}</td><td>{{ $r->label }}</td>@if($group === 'siswa')<td>{{ $r->extra }}</td>@endif
                <td>{{ $r->hadir }}</td><td>{{ $r->sakit }}</td><td>{{ $r->izin }}</td><td>{{ $r->alfa }}</td><td>{{ (int) $r->terlambat }}</td><td>{{ $r->total }}</td>
                <td><div class="progress progress-lg"><div class="progress-bar {{ $r->persen >= 90 ? 'bg-success' : ($r->persen >= 75 ? 'bg-warning' : 'bg-danger') }}" style="width:{{ $r->persen }}%">{{ $r->persen }}%</div></div></td></tr>
        @empty<tr><td colspan="11" class="text-center text-muted py-4">Tidak ada data pada periode ini.</td></tr>@endforelse
        </tbody></table></div>
</div></div>
@endsection
