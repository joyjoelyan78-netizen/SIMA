@extends('layouts.app')
@section('title', 'Riwayat Absensi Siswa')
@section('content')
<h3 class="page-title mb-3">Riwayat Absensi Siswa</h3>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / NIS"></div>
        <div class="col-md-2"><select name="class_id" class="form-select" data-autosubmit><option value="">Semua kelas</option>@foreach($classes as $id => $n)<option value="{{ $id }}" @selected(request('class_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="subject_id" class="form-select" data-autosubmit><option value="">Semua mapel</option>@foreach($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="status" class="form-select" data-autosubmit><option value="">Semua status</option>@foreach($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Tanggal</th><th>NIS</th><th>Siswa</th><th>Kelas</th><th>Mapel</th><th>Status</th><th>Diinput</th></tr></thead>
        <tbody>
        @forelse($items as $r)
            <tr><td>{{ \Carbon\Carbon::parse($r->date)->format('d/m/Y') }}</td><td>{{ $r->nis }}</td><td>{{ $r->student }}</td><td>{{ $r->class }}</td><td>{{ $r->subject }}</td>
                <td>@include('partials.status-badge', ['s' => $r->status]) @if($r->is_late)<span class="badge bg-warning text-dark">Terlambat</span>@endif</td>
                <td><small>{{ $r->recorder }}<br>{{ \Carbon\Carbon::parse($r->recorded_at)->format('d/m H:i') }}</small></td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>@endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
