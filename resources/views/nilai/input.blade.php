@extends('layouts.app')
@section('title', 'Input Nilai')
@section('content')
<h3 class="page-title mb-1">Input Nilai — {{ $component->name }}</h3>
<p class="text-muted">{{ $component->schoolClass->name }} / {{ $component->subject->name }} · KKM {{ $component->subject->kkm }}. Kosongkan kolom jika siswa belum memiliki nilai (kosong tidak dihitung sebagai 0).</p>
<form method="POST" action="{{ route('nilai.simpan', $component) }}">
    @csrf
    <div class="card"><div class="card-body">
        <div class="table-responsive"><table class="table align-middle table-narrow-720">
            <thead><tr><th>#</th><th>NIS</th><th>Nama</th><th class="col-score">Nilai (0–100)</th></tr></thead>
            <tbody>
            @foreach($students as $s)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $s->nis }}</td><td>{{ $s->name }}</td>
                    <td><input type="number" step="0.01" min="0" max="100" name="score[{{ $s->id }}]" value="{{ old("score.$s->id", $scores[$s->id] ?? '') }}" class="form-control form-control-sm @error("score.$s->id") is-invalid @enderror"></td></tr>
            @endforeach
            </tbody></table></div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Nilai</button>
        <a href="{{ route('nilai.index', ['class_id' => $component->class_id, 'subject_id' => $component->subject_id]) }}" class="btn btn-outline-secondary">Kembali</a>
    </div></div>
</form>
@endsection
