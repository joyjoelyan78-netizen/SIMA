@extends('layouts.app')
@section('title', 'Nilai Perilaku')
@section('content')
<h3 class="page-title mb-1">Nilai Perilaku Siswa</h3>
<p class="text-muted">Semester {{ $sem->label }}. Skor 0–100 (dipakai sebagai kriteria Perilaku pada SPK Siswa Terbaik). Kosong = belum dinilai.</p>
<form method="POST" action="{{ route('wali.perilaku.simpan') }}">@csrf
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle table-narrow-820">
    <thead><tr><th>#</th><th>Nama</th><th class="col-score">Skor</th><th>Catatan</th></tr></thead><tbody>
    @foreach($students as $s)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $s->name }}</td>
            <td><input type="number" step="0.01" min="0" max="100" name="score[{{ $s->id }}]" value="{{ old("score.$s->id", $scores[$s->id]->score ?? '') }}" class="form-control form-control-sm"></td>
            <td><input name="note[{{ $s->id }}]" value="{{ old("note.$s->id", $scores[$s->id]->note ?? '') }}" maxlength="255" class="form-control form-control-sm"></td></tr>
    @endforeach
    </tbody></table></div>
    <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div></div>
</form>
@endsection
