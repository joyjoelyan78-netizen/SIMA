@extends('layouts.app')
@section('title', 'Detail '.$cfg['title'])
@section('content')
@php($slug = $cfg['slug'])
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="page-title mb-0">Detail {{ $cfg['title'] }}</h3>
    <div>
        <a href="{{ route("master.$slug.edit", $item->id) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route("master.$slug.index") }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>
<div class="card"><div class="card-body">
    <dl class="row mb-0">
        @foreach($cfg['columns'] as $label => $col)
            <dt class="col-sm-3">{{ $label }}</dt><dd class="col-sm-9">@include('master._cell', ['row' => $item, 'col' => $col])</dd>
        @endforeach
        @foreach($cfg['fields'] as $f)
            @continue(in_array($f['type'] ?? 'text', ['password']) || ! empty($f['virtual']) || in_array($f['name'], array_map(fn ($c) => is_string($c) ? $c : '', $cfg['columns']), true))
            <dt class="col-sm-3">{{ $f['label'] }}</dt><dd class="col-sm-9">{{ data_get($item, $f['name']) instanceof \Carbon\CarbonInterface ? data_get($item, $f['name'])->format('d/m/Y') : (data_get($item, $f['name']) ?? '-') }}</dd>
        @endforeach
    </dl>
</div></div>
@endsection
