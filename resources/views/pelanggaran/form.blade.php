@extends('layouts.app')
@section('title', $item->exists ? 'Edit Pelanggaran' : 'Catat Pelanggaran')
@section('content')
<h3 class="page-title mb-3">{{ $item->exists ? 'Edit' : 'Catat' }} Pelanggaran</h3>
<div class="card"><div class="card-body">
    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('pelanggaran.update', $item) : route('pelanggaran.store') }}" class="row g-3">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label">Siswa *</label><select name="student_id" class="form-select" required><option value="">— pilih —</option>@foreach($students as $id => $l)<option value="{{ $id }}" @selected(old('student_id', $item->student_id) == $id)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Jenis Pelanggaran *</label><select name="violation_type_id" class="form-select" required><option value="">— pilih —</option>@foreach($types as $t)<option value="{{ $t->id }}" @selected(old('violation_type_id', $item->violation_type_id) == $t->id)>[{{ ucfirst($t->category) }}] {{ $t->name }} ({{ $t->points }} poin)</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Tanggal Kejadian *</label><input type="date" name="date" value="{{ old('date', $item->date?->format('Y-m-d')) }}" class="form-control" required max="{{ now()->toDateString() }}"></div>
        <div class="col-md-8"><label class="form-label">Bukti foto/dokumen (JPG/PNG/PDF, maks 2 MB)</label><input type="file" name="evidence" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
        <div class="col-12"><label class="form-label">Keterangan</label><textarea name="description" rows="3" class="form-control" maxlength="1000">{{ old('description', $item->description) }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button> <a href="{{ route('pelanggaran.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div></div>
@endsection
