@extends('layouts.app')
@section('title', $item->exists ? 'Edit Prestasi' : 'Tambah Prestasi')
@section('content')
<h3 class="page-title mb-3">{{ $item->exists ? 'Edit' : 'Tambah' }} Prestasi</h3>
<div class="card"><div class="card-body">
    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('prestasi.update', $item) : route('prestasi.store') }}" class="row g-3">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label">Siswa *</label><select name="student_id" class="form-select" required><option value="">— pilih —</option>@foreach($students as $id => $l)<option value="{{ $id }}" @selected(old('student_id', $item->student_id) == $id)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Jenis Prestasi *</label>
            <select name="achievement_type_id" id="typeSel" class="form-select" required><option value="">— pilih —</option>@foreach($types as $t)<option value="{{ $t->id }}" data-points="{{ $t->default_points }}" @selected(old('achievement_type_id', $item->achievement_type_id) == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Judul / Nama Lomba *</label><input name="title" value="{{ old('title', $item->title) }}" class="form-control" required maxlength="255"></div>
        <div class="col-md-3"><label class="form-label">Tingkat *</label><select name="level" class="form-select" required>@foreach($levels as $k => $l)<option value="{{ $k }}" @selected(old('level', $item->level) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Tanggal *</label><input type="date" name="date" value="{{ old('date', $item->date?->format('Y-m-d')) }}" class="form-control" required max="{{ now()->toDateString() }}"></div>
        <div class="col-md-3"><label class="form-label">Poin (0–100) *</label><input type="number" id="pts" name="points" value="{{ old('points', $item->points) }}" class="form-control" min="0" max="100" required></div>
        <div class="col-md-9"><label class="form-label">Bukti (JPG/PNG/PDF, maks 2 MB)</label><input type="file" name="evidence" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
        <div class="col-12"><label class="form-label">Keterangan</label><textarea name="description" rows="3" class="form-control" maxlength="1000">{{ old('description', $item->description) }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button> <a href="{{ route('prestasi.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div></div>
@endsection
@push('scripts')
<script>document.getElementById('typeSel').addEventListener('change', function () { var o = this.selectedOptions[0]; var p = document.getElementById('pts'); if (o && o.dataset.points && !p.value) p.value = o.dataset.points; });</script>
@endpush
