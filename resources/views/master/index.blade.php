@extends('layouts.app')
@section('title', $cfg['title'])
@section('content')
@php($slug = $cfg['slug'])
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="page-title mb-0">{{ $cfg['title'] }}</h3>
    <a href="{{ route("master.$slug.create") }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah</a>
</div>
<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-12 col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari..."></div>
            @foreach(($cfg['filters'] ?? []) as $name => $f)
                @php($opts = is_callable($f['options']) ? $f['options']() : $f['options'])
                <div class="col-md-2">
                    <select name="{{ $name }}" class="form-select" data-autosubmit>
                        <option value="">{{ $f['label'] }}: semua</option>
                        @foreach($opts as $v => $l)<option value="{{ $v }}" @selected((string) request($name) === (string) $v)>{{ $l }}</option>@endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-12 col-md-auto d-flex gap-2 align-items-center"><button class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
                @if(request()->query())<a href="{{ route("master.$slug.index") }}" class="btn btn-link">Reset</a>@endif</div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th class="col-narrow">#</th>@foreach($cfg['columns'] as $label => $_)<th>{{ $label }}</th>@endforeach<th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($items as $row)
                    <tr>
                        <td>{{ $items->firstItem() + $loop->index }}</td>
                        @foreach($cfg['columns'] as $label => $col)
                            <td>@include('master._cell', ['row' => $row, 'col' => $col])</td>
                        @endforeach
                        <td class="table-actions">
                            <a href="{{ route("master.$slug.show", $row->id) }}" class="btn btn-sm btn-outline-secondary" title="Lihat"><i class="bi bi-eye"></i></a>
                            <a href="{{ route("master.$slug.edit", $row->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route("master.$slug.destroy", $row->id) }}" class="d-inline" data-confirm="Yakin menghapus data ini?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($cfg['columns']) + 2 }}" class="empty-state"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Belum ada data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    </div>
</div>
@endsection
