@extends('layouts.app')
@section('title', 'Konseling')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title mb-0">Bimbingan Konseling</h3>
    @if(auth()->user()->isBk())<a href="{{ route('konseling.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Catatan Baru</a>@endif</div>
<div class="alert alert-info small"><i class="bi bi-shield-lock"></i> Data konseling bersifat rahasia dan akses dibatasi sesuai kewenangan.</div>
<div class="card"><div class="card-body">
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / NIS"></div>
        <div class="col-md-3"><select name="status" class="form-select" data-autosubmit><option value="">Semua status</option>@foreach(['baru','proses','selesai'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i></button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Tanggal</th><th>Siswa</th><th>Jenis Masalah</th><th>Konselor</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $r)
            <tr><td>{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->student->name }}</td><td>{{ $r->issue_type }}</td><td>{{ $r->counselor->name }}</td><td>@include('partials.status-badge', ['s' => $r->status])</td>
                <td class="text-end text-nowrap"><a href="{{ route('konseling.show', $r) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                    @if($canManage)<a href="{{ route('konseling.edit', $r) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>@endif</td></tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-4">Belum ada data.</td></tr>@endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
