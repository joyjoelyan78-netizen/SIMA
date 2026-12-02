@extends('layouts.app')
@section('title', 'Profil')
@section('content')
<h3 class="page-title mb-3">Profil Saya</h3>
<div class="card"><div class="card-body"><dl class="row mb-0">
    <dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $student->name }}</dd>
    <dt class="col-sm-3">NIS / NISN</dt><dd class="col-sm-9">{{ $student->nis }} / {{ $student->nisn ?? '-' }}</dd>
    <dt class="col-sm-3">Kelas</dt><dd class="col-sm-9">{{ $class?->name ?? '-' }}</dd>
    <dt class="col-sm-3">Jenis Kelamin</dt><dd class="col-sm-9">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
    <dt class="col-sm-3">Tanggal Lahir</dt><dd class="col-sm-9">{{ $student->birth_date?->format('d/m/Y') ?? '-' }}</dd>
    <dt class="col-sm-3">Orang Tua/Wali</dt><dd class="col-sm-9">{{ $student->parent_name ?? '-' }}</dd>
    <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $student->address ?? '-' }}</dd>
</dl></div></div>
@endsection
