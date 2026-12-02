@extends('layouts.app')
@section('title', 'Prestasi')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title mb-0">Prestasi Siswa</h3>
    @can('create', \App\Models\Achievement::class)<a href="{{ route('prestasi.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah</a>@endcan</div>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / NIS"></div>
        <div class="col-md-3"><select name="achievement_type_id" class="form-select" data-autosubmit><option value="">Semua jenis</option>@foreach($types as $id => $n)<option value="{{ $id }}" @selected(request('achievement_type_id') == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-3"><select name="level" class="form-select" data-autosubmit><option value="">Semua tingkat</option>@foreach($levels as $k => $l)<option value="{{ $k }}" @selected(request('level') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i></button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Tanggal</th><th>Siswa</th><th>Prestasi</th><th>Jenis</th><th>Tingkat</th><th>Poin</th><th>Bukti</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $a)
            <tr><td>{{ $a->date->format('d/m/Y') }}</td><td>{{ $a->student->name }}</td><td>{{ $a->title }}</td><td>{{ $a->type->name }}</td><td>{{ $levels[$a->level] }}</td><td>{{ $a->points }}</td>
                <td>@if($a->evidence_path)<a href="{{ route('prestasi.bukti', $a) }}" target="_blank"><i class="bi bi-paperclip"></i></a>@else - @endif</td>
                <td class="text-end text-nowrap">
                    @can('update', $a)<a href="{{ route('prestasi.edit', $a) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>@endcan
                    @can('delete', $a)<form method="POST" action="{{ route('prestasi.destroy', $a) }}" class="d-inline" data-confirm="Hapus prestasi ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>@endcan
                </td></tr>
        @empty<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>@endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
