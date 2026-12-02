@extends('layouts.app')
@section('title', 'Pengajuan Izin/Sakit')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="page-title mb-0">Pengajuan Izin/Sakit Guru</h3>
    @if(auth()->user()->canTeach())<a href="{{ route('izin.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajukan</a>@endif
</div>
<div class="card"><div class="card-body">
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Guru</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($items as $r)
            <tr>
                <td>{{ $r->teacher->name }}</td><td>{{ ucfirst($r->type) }}</td>
                <td>{{ $r->start_date->format('d/m/Y') }} – {{ $r->end_date->format('d/m/Y') }}</td>
                <td class="cell-wrap">{{ $r->reason }} @if($r->attachment_path)<a href="{{ route('izin.lampiran', $r) }}" target="_blank"><i class="bi bi-paperclip"></i></a>@endif</td>
                <td>@include('partials.status-badge', ['s' => $r->status])@if($r->review_note)<br><small class="text-muted">{{ $r->review_note }}</small>@endif</td>
                <td class="text-nowrap">
                    @if(auth()->user()->isAdmin() && $r->status === 'pending')
                        <form method="POST" action="{{ route('izin.review', $r) }}" class="d-flex gap-1">@csrf
                            <input type="text" name="review_note" class="form-control form-control-sm" placeholder="Catatan" maxlength="500">
                            <button name="decision" value="approved" class="btn btn-sm btn-success" title="Setujui"><i class="bi bi-check-lg"></i></button>
                            <button name="decision" value="rejected" class="btn btn-sm btn-danger" title="Tolak"><i class="bi bi-x-lg"></i></button>
                        </form>
                    @elseif(auth()->user()->teacher?->id === $r->teacher_id && $r->status === 'pending')
                        <form method="POST" action="{{ route('izin.destroy', $r) }}" data-confirm="Batalkan pengajuan ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Batalkan</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr>
        @endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div></div>
@endsection
