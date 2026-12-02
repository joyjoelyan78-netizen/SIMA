@extends('layouts.app')
@section('title', $item->exists ? 'Edit Konseling' : 'Catatan Konseling')
@section('content')
<h3 class="page-title mb-3">{{ $item->exists ? 'Edit' : 'Tambah' }} Catatan Konseling</h3>
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $item->exists ? route('konseling.update', $item) : route('konseling.store') }}" class="row g-3">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label">Siswa *</label><select name="student_id" class="form-select" required><option value="">— pilih —</option>@foreach($students as $s)<option value="{{ $s->id }}" @selected(old('student_id', $item->student_id) == $s->id)>{{ $s->nis }} — {{ $s->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Tanggal *</label><input type="date" name="date" value="{{ old('date', $item->date?->format('Y-m-d')) }}" class="form-control" required max="{{ now()->toDateString() }}"></div>
        <div class="col-md-3"><label class="form-label">Status *</label><select name="status" class="form-select">@foreach(['baru','proses','selesai'] as $s)<option value="{{ $s }}" @selected(old('status', $item->status) === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Jenis Permasalahan *</label><input name="issue_type" value="{{ old('issue_type', $item->issue_type) }}" class="form-control" required maxlength="80" list="issues"><datalist id="issues"><option>Kehadiran</option><option>Kedisiplinan</option><option>Akademik</option><option>Hubungan sosial</option><option>Motivasi belajar</option></datalist></div>
        <div class="col-12"><label class="form-label">Ringkasan Konseling *</label><textarea name="summary" rows="3" class="form-control" required>{{ old('summary', $item->summary) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Tindak Lanjut</label><textarea name="follow_up" rows="3" class="form-control">{{ old('follow_up', $item->follow_up) }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Rekomendasi</label><textarea name="recommendation" rows="3" class="form-control">{{ old('recommendation', $item->recommendation) }}</textarea></div>
        <div class="col-12"><label class="form-label text-danger">Catatan Rahasia (hanya Guru BK & Admin)</label><textarea name="confidential_notes" rows="3" class="form-control">{{ old('confidential_notes', $item->confidential_notes) }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button> <a href="{{ route('konseling.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div></div>
@endsection
