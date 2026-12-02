@extends('layouts.app')
@section('title', 'Profil & Kata Sandi')
@section('content')
<h3 class="page-title mb-3">Profil & Kata Sandi</h3>
<div class="card maxw-640"><div class="card-body">
    <form method="POST" action="{{ route('profil.update') }}" class="row g-3">@csrf @method('PUT')
        <div class="col-12"><label class="form-label">Nama</label><input class="form-control" value="{{ $user->name }}" disabled></div>
        <div class="col-12"><label class="form-label">Username</label><input class="form-control" value="{{ $user->username }}" disabled></div>
        <div class="col-12"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control"></div>
        <hr class="my-1"><div class="col-12 small text-muted">Isi bagian berikut hanya jika ingin mengganti kata sandi (min. 8 karakter, huruf dan angka).</div>
        <div class="col-12"><label class="form-label">Kata sandi saat ini</label><input type="password" name="current_password" class="form-control" autocomplete="current-password"></div>
        <div class="col-md-6"><label class="form-label">Kata sandi baru</label><input type="password" name="password" class="form-control" autocomplete="new-password"></div>
        <div class="col-md-6"><label class="form-label">Konfirmasi</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button></div>
    </form></div></div>
@endsection
