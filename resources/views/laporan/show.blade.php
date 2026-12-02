@extends('layouts.app')
@section('title', $data['title'])
@section('content')
<h3 class="page-title mb-3">{{ $data['title'] }}</h3>
<div class="card mb-3 no-print"><div class="card-body">
    <form method="GET" class="row g-2">
        <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" value="{{ $f['from'] ?? '' }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" value="{{ $f['to'] ?? '' }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small">Kelas</label><select name="class_id" class="form-select"><option value="">Semua</option>@foreach($classes as $id => $n)<option value="{{ $id }}" @selected(($f['class_id'] ?? null) == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Mapel</label><select name="subject_id" class="form-select"><option value="">Semua</option>@foreach($subjects as $id => $n)<option value="{{ $id }}" @selected(($f['subject_id'] ?? null) == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Semester</label><select name="semester_id" class="form-select"><option value="">Aktif/Semua</option>@foreach($semesters as $id => $n)<option value="{{ $id }}" @selected(($f['semester_id'] ?? null) == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Tahun Ajaran</label><select name="academic_year_id" class="form-select"><option value="">Aktif</option>@foreach($years as $id => $n)<option value="{{ $id }}" @selected(($f['academic_year_id'] ?? null) == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="btn btn-outline-secondary" target="_blank" href="{{ route('laporan.cetak', ['type' => $type] + request()->query()) }}"><i class="bi bi-printer"></i> Cetak</a>
            <a class="btn btn-outline-success" href="{{ route('laporan.excel', ['type' => $type] + request()->query()) }}"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            <a class="btn btn-outline-danger" href="{{ route('laporan.pdf', ['type' => $type] + request()->query()) }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
        </div>
    </form></div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-sm table-striped align-middle">
    <thead><tr><th>#</th>@foreach($data['headings'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
    @forelse($data['rows'] as $row)<tr><td>{{ $loop->iteration }}</td>@foreach($row as $c)<td>{{ $c }}</td>@endforeach</tr>
    @empty<tr><td colspan="{{ count($data['headings']) + 1 }}" class="text-center text-muted py-3">Tidak ada data.</td></tr>@endforelse</tbody></table></div>
    <div class="small text-muted">{{ count($data['rows']) }} baris</div></div></div>
@endsection
