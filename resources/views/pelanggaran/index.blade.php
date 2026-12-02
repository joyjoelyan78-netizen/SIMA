@extends('layouts.app')
@section('title', 'Pelanggaran')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title mb-0">Pelanggaran Siswa</h3>
    @can('create', \App\Models\StudentViolation::class)<a href="{{ route('pelanggaran.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Catat</a>@endcan</div>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / NIS"></div>
        <div class="col-md-4"><select name="violation_type_id" class="form-select" data-autosubmit><option value="">Semua jenis</option>@foreach($types as $id => $n)<option value="{{ $id }}" @selected(request('violation_type_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i></button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Tanggal</th><th>Siswa</th><th>Pelanggaran</th><th>Kategori</th><th>Poin</th><th>Pencatat</th><th>Bukti</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $v)
            <tr><td>{{ $v->date->format('d/m/Y') }}</td>
                <td><a href="{{ route('pelanggaran.siswa', $v->student_id) }}">{{ $v->student->name }}</a></td>
                <td>{{ $v->type->name }}</td><td>@include('partials.status-badge', ['s' => $v->type->category])</td><td>{{ $v->points }}</td><td>{{ $v->recorder->name }}</td>
                <td>@if($v->evidence_path)<a href="{{ route('pelanggaran.bukti', $v) }}" target="_blank"><i class="bi bi-paperclip"></i></a>@else - @endif</td>
                <td class="text-end text-nowrap">
                    @can('update', $v)<a href="{{ route('pelanggaran.edit', $v) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>@endcan
                    @can('delete', $v)<form method="POST" action="{{ route('pelanggaran.destroy', $v) }}" class="d-inline" data-confirm="Hapus catatan pelanggaran ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>@endcan
                </td></tr>
        @empty<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>@endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
