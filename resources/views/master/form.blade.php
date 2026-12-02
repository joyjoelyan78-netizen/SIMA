@extends('layouts.app')
@section('title', ($mode === 'create' ? 'Tambah ' : 'Edit ').$cfg['title'])
@section('content')
@php($slug = $cfg['slug'])
<h3 class="page-title mb-3">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} {{ $cfg['title'] }}</h3>
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $mode === 'create' ? route("master.$slug.store") : route("master.$slug.update", $item->id) }}" autocomplete="off">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif
            <div class="row g-3">
                @foreach($cfg['fields'] as $f)
                    @include('master._field', ['f' => $f, 'item' => $item])
                @endforeach
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Simpan</button>
                <a href="{{ route("master.$slug.index") }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
