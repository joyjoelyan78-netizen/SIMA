@extends('layouts.app')
@section('title', 'Nilai Akademik')
@section('content')
<h3 class="page-title mb-1">Nilai Akademik</h3>
<p class="text-muted">Semester aktif: {{ $sem->label }}. Pilih kelas dan mata pelajaran yang Anda ajar.</p>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card"><div class="card-header">Kelas & Mapel Saya</div>
            <div class="list-group list-group-flush">
                @forelse($combos as $c)
                    <a class="list-group-item list-group-item-action {{ $selected && $selected['class']->id === $c->class_id && $selected['subject']->id === $c->subject_id ? 'active' : '' }}"
                       href="{{ route('nilai.index', ['class_id' => $c->class_id, 'subject_id' => $c->subject_id]) }}">{{ $c->schoolClass->name }} — {{ $c->subject->name }}</a>
                @empty
                    <div class="list-group-item text-muted">Belum ada jadwal mengajar.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        @if($selected)
            <div class="card mb-3"><div class="card-header">Komponen Nilai — {{ $selected['class']->name }} / {{ $selected['subject']->name }}</div><div class="card-body">
                <form method="POST" action="{{ route('nilai.komponen.store') }}" class="row g-2 mb-3">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selected['class']->id }}"><input type="hidden" name="subject_id" value="{{ $selected['subject']->id }}">
                    <div class="col-md-3"><select name="type" class="form-select" required>@foreach($types as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-4"><input name="name" value="{{ old('name') }}" class="form-control" placeholder="Nama (mis. Tugas 4)" required maxlength="120"></div>
                    <div class="col-md-3"><input type="date" name="date" value="{{ old('date') }}" class="form-control"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Tambah</button></div>
                </form>
                <div class="table-responsive"><table class="table align-middle">
                    <thead><tr><th>Jenis</th><th>Nama</th><th>Tanggal</th><th>Terisi</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($components as $c)
                        <tr><td>{{ $types[$c->type] }}</td><td>{{ $c->name }}</td><td>{{ $c->date?->format('d/m/Y') ?? '-' }}</td><td>{{ $c->grades_count }} siswa</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('nilai.input', $c) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square"></i> Input</a>
                                <form method="POST" action="{{ route('nilai.komponen.destroy', $c) }}" class="d-inline" data-confirm="Hapus komponen beserta seluruh nilainya?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                            </td></tr>
                    @empty<tr><td colspan="5" class="text-center text-muted py-3">Belum ada komponen nilai.</td></tr>@endforelse
                    </tbody></table></div>
                <a class="btn btn-outline-primary" href="{{ route('nilai.rekap', ['class_id' => $selected['class']->id, 'subject_id' => $selected['subject']->id]) }}"><i class="bi bi-table"></i> Lihat Rekap</a>
            </div></div>
        @endif
    </div>
</div>
@endsection
