@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<h3 class="page-title mb-3">Laporan</h3>
<div class="row g-3">
@foreach($types as $k => $l)
    <div class="col-sm-6 col-lg-4 col-xl-3"><a href="{{ route('laporan.show', $k) }}" class="card h-100 text-decoration-none stat-card tone-{{ ['blue','green','purple','orange','cyan','navy'][$loop->index % 6] }}"><div class="card-body d-flex align-items-center gap-3"><div class="icon"><i class="bi bi-file-earmark-bar-graph"></i></div><div class="stat-title">{{ $l }}</div><i class="bi bi-chevron-right ms-auto text-muted"></i></div></a></div>
@endforeach
</div>
@endsection
