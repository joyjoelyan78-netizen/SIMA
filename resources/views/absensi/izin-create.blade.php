@extends('layouts.app')
@section('title', 'Ajukan Izin/Sakit')
@section('content')
<h3 class="page-title mb-3">Ajukan Izin / Sakit</h3>
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        <div class="col-md-4"><label class="form-label">Jenis</label>
            <select name="type" class="form-select" required><option value="izin" @selected(old('type')==='izin')>Izin</option><option value="sakit" @selected(old('type')==='sakit')>Sakit</option></select></div>
        <div class="col-md-4"><label class="form-label">Tanggal Mulai</label><input type="date" name="start_date" value="{{ old('start_date') }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Tanggal Selesai</label><input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Alasan</label><textarea name="reason" rows="3" class="form-control" required maxlength="1000">{{ old('reason') }}</textarea></div>
        <div class="col-md-6"><label class="form-label">Lampiran (opsional: JPG/PNG/PDF, maks 2 MB)</label><input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-send"></i> Kirim</button> <a href="{{ route('izin.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div></div>
@endsection
