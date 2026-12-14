
@extends('layouts.app')

@section('title', 'Riwayat Absensi Guru')

@section('content')

{{-- Header halaman --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h3 class="page-title mb-1">Riwayat Absensi Guru</h3>
        <p class="text-muted small mb-0">
            <i class="bi bi-clock-history me-1"></i>
            Riwayat pencatatan kehadiran guru
        </p>
    </div>
</div>

{{-- Filter riwayat --}}
<div class="card mb-4">
    <div class="card-body">

        <form method="GET" class="row g-2 align-items-end">

            {{-- Filter guru khusus admin --}}
            @if(auth()->user()->isAdmin())
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">
                        Pilih Guru
                    </label>

                    <select name="teacher_id"
                            class="form-select"
                            data-autosubmit>
                        <option value="">Semua Guru</option>

                        @foreach($teachers as $id => $n)
                            <option value="{{ $id }}"
                                @selected(request('teacher_id') == $id)>
                                {{ $n }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Filter tanggal mulai --}}
            <div class="col-md-2">
                <label class="form-label small fw-semibold">
                    Dari Tanggal
                </label>

                <input
                    type="date"
                    name="from"
                    value="{{ request('from') }}"
                    class="form-control"
                >
            </div>

            {{-- Filter tanggal akhir --}}
            <div class="col-md-2">
                <label class="form-label small fw-semibold">
                    Sampai Tanggal
                </label>

                <input
                    type="date"
                    name="to"
                    value="{{ request('to') }}"
                    class="form-control"
                >
            </div>

            {{-- Filter status --}}
            <div class="col-md-2">
                <label class="form-label small fw-semibold">
                    Status Absensi
                </label>

                <select name="status"
                        class="form-select"
                        data-autosubmit>
                    <option value="">Semua Status</option>

                    @foreach(['hadir', 'terlambat', 'izin', 'sakit', 'alfa'] as $s)
                        <option value="{{ $s }}"
                            @selected(request('status') === $s)>
                            {{ ucfirst($s) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Tombol filter --}}
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-funnel me-1"></i>
                    Filter
                </button>

                <a href="{{ route('absensi-guru.riwayat') }}"
                   class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset
                </a>
            </div>

        </form>
    </div>
</div>

{{-- Tabel riwayat absensi --}}
<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-semibold">
            <i class="bi bi-list-ul me-1"></i>
            Data Riwayat Absensi
        </div>

        <span class="badge bg-primary">
            {{ $items->total() }} Data
        </span>
    </div>

    <div class="card-body p-0">

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th class="text-center">No.</th>
                        <th>Tanggal</th>
                        <th>Guru</th>
                        <th>Kelas / Mapel</th>
                        <th>Jam</th>
                        <th>Status</th>
                        <th>Jarak</th>
                        <th>Akurasi</th>
                        <th>Lokasi</th>
                        <th>Foto</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($items as $a)
                        <tr>

                            {{-- Nomor --}}
                            <td class="text-center">
                                {{ $items->firstItem() + $loop->index }}
                            </td>

                            {{-- Tanggal --}}
                            <td class="text-nowrap">
                                {{ $a->date?->format('d/m/Y') ?? '-' }}
                            </td>

                            {{-- Nama guru --}}
                            <td>
                                <div class="fw-semibold">
                                    {{ $a->teacher?->name ?? '-' }}
                                </div>
                            </td>

                            {{-- Kelas dan mata pelajaran --}}
                            <td>
                                <div>
                                    {{ $a->schedule?->schoolClass?->name ?? '-' }}
                                </div>

                                <small class="text-muted">
                                    {{ $a->schedule?->subject?->name ?? '-' }}
                                </small>
                            </td>

                            {{-- Waktu absensi --}}
                            <td class="text-nowrap">
                                @if($a->checked_in_at)
                                    <i class="bi bi-clock me-1 text-muted"></i>
                                    {{ $a->checked_in_at->format('H:i') }}

                                    @if($a->late_minutes > 0)
                                        <small class="text-danger">
                                            (+{{ $a->late_minutes }}m)
                                        </small>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="text-nowrap">
                                @include('partials.status-badge', [
                                    's' => $a->status
                                ])

                                @if($a->is_demo)
                                    <span class="badge bg-dark">DEMO</span>
                                @endif
                            </td>

                            {{-- Jarak --}}
                            <td class="text-nowrap">
                                {{ $a->distance_m !== null
                                    ? number_format($a->distance_m, 0).' m'
                                    : '-' }}
                            </td>

                            {{-- Akurasi GPS --}}
                            <td class="text-nowrap">
                                {{ $a->gps_accuracy_m !== null
                                    ? '±'.round($a->gps_accuracy_m).' m'
                                    : '-' }}
                            </td>

                            {{-- Koordinat lokasi --}}
                            <td class="text-nowrap">
                                @if($a->latitude !== null && $a->longitude !== null)
                                    <small>
                                        {{ number_format($a->latitude, 5) }},
                                        {{ number_format($a->longitude, 5) }}
                                    </small>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- Foto absensi --}}
                            <td class="text-center">
                                <a href="{{ route('absensi-guru.foto', $a) }}"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="Lihat Foto Absensi">
                                    <i class="bi bi-image"></i>
                                </a>
                            </td>

                        </tr>

                    @empty

                        {{-- Jika belum ada data --}}
                        <tr>
                            <td colspan="10" class="text-center py-5">

                                <div class="text-muted fs-1 mb-2">
                                    <i class="bi bi-inbox"></i>
                                </div>

                                <div class="fw-semibold">
                                    Belum Ada Data Absensi
                                </div>

                                <div class="text-muted small mt-1">
                                    Data riwayat absensi belum tersedia
                                    atau tidak ditemukan berdasarkan filter.
                                </div>

                            </td>
                        </tr>

                    @endforelse
                </tbody>

            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($items->hasPages())
        <div class="card-footer">
            {{ $items->withQueryString()->links() }}
        </div>
    @endif

</div>

@endsection
