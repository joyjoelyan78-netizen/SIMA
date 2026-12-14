
@extends('layouts.app')

@section('title', 'Monitoring Absensi Guru')

@section('content')

{{-- Header halaman --}}
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h3 class="page-title mb-1">Monitoring Absensi Guru</h3>
        <p class="text-muted mb-0">
            <i class="bi bi-calendar3 me-1"></i>
            {{ $today->translatedFormat('l, d F Y') }}
        </p>
    </div>

    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>
        Kembali ke Dashboard
    </a>
</div>

{{-- Ringkasan monitoring --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100 border-warning">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="fs-1 text-warning">
                    <i class="bi bi-person-exclamation"></i>
                </div>
                <div>
                    <div class="text-muted small">Guru Belum Absensi</div>
                    <div class="fs-3 fw-bold">
                        {{ $totalBelumAbsen }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100 border-primary">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="fs-1 text-primary">
                    <i class="bi bi-clipboard-check"></i>
                </div>
                <div>
                    <div class="text-muted small">Menunggu Konfirmasi Admin</div>
                    <div class="fs-3 fw-bold">
                        {{ $totalMenungguKonfirmasi }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Informasi waktu monitoring --}}
<div class="alert alert-info d-flex align-items-center gap-3 mb-4">
    <i class="bi bi-calendar-event fs-4"></i>

    <div>
        <div>
            <strong>Tanggal Monitoring:</strong>
            {{ $today->format('d-m-Y') }}
        </div>

        <div>
            <strong>Waktu Monitoring:</strong>
            {{ $now->format('H:i:s') }}
        </div>

        <div class="small text-muted">
            Data diperbarui ketika halaman dimuat ulang.
        </div>
    </div>
</div>

{{-- Daftar guru yang perlu dikonfirmasi --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-semibold">
            <i class="bi bi-list-ul me-1"></i>
            Daftar Guru yang Perlu Dikonfirmasi
        </div>

        <a href="{{ route('absensi-guru.monitoring') }}"
           class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-clockwise me-1"></i>
            Muat Ulang
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th class="text-center">No.</th>
                        <th>Guru</th>
                        <th>Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Jam Mengajar</th>
                        <th>Batas Absensi</th>
                        <th>Status</th>
                        <th style="min-width: 280px;">Konfirmasi Admin</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($schedules as $schedule)
                        <tr>
                            {{-- Nomor --}}
                            <td class="text-center">
                                {{ $loop->iteration }}
                            </td>

                            {{-- Informasi guru --}}
                            <td>
                                <div class="fw-semibold">
                                    {{ $schedule->teacher?->name ?? '-' }}
                                </div>

                                <div class="text-muted small">
                                    ID Jadwal: {{ $schedule->id }}
                                </div>
                            </td>

                            {{-- Kelas --}}
                            <td>
                                {{ $schedule->schoolClass?->name ?? '-' }}
                            </td>

                            {{-- Mata pelajaran --}}
                            <td>
                                {{ $schedule->subject?->name ?? '-' }}
                            </td>

                            {{-- Jam mengajar --}}
                            <td class="text-nowrap">
                                <i class="bi bi-clock me-1 text-muted"></i>

                                {{ $schedule->teaching_start->format('H:i') }}

                                @if(!empty($schedule->end_time))
                                    – {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }}
                                @endif
                            </td>

                            {{-- Batas absensi --}}
                            <td class="text-nowrap">
                                {{ $schedule->attendance_deadline->format('H:i:s') }}
                            </td>

                            {{-- Status absensi --}}
                            <td>
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    Belum Absensi
                                </span>
                            </td>

                            {{-- Form konfirmasi admin --}}
                            <td>
                                <form
                                    action="{{ route('absensi-guru.monitoring.status', $schedule) }}"
                                    method="POST"
                                    class="border rounded p-2"
                                >
                                    @csrf

                                    {{-- Pilihan status --}}
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold">
                                            Tetapkan Status
                                        </label>

                                        <select
                                            name="status"
                                            class="form-select form-select-sm"
                                            required
                                        >
                                            <option value="">
                                                -- Pilih Status --
                                            </option>

                                            <option value="hadir">Hadir</option>
                                            <option value="izin">Izin</option>
                                            <option value="sakit">Sakit</option>
                                            <option value="alfa">Alfa</option>
                                        </select>
                                    </div>

                                    {{-- Catatan admin --}}
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold">
                                            Catatan Admin (Opsional)
                                        </label>

                                        <textarea
                                            name="admin_note"
                                            class="form-control form-control-sm"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Masukkan keterangan jika diperlukan..."
                                        ></textarea>
                                    </div>

                                    {{-- Tombol simpan --}}
                                    <button
                                        type="submit"
                                        class="btn btn-primary btn-sm w-100"
                                        onclick="return confirm('Apakah Anda yakin ingin menetapkan status absensi guru ini?')"
                                    >
                                        <i class="bi bi-check-circle me-1"></i>
                                        Simpan Konfirmasi
                                    </button>
                                </form>
                            </td>
                        </tr>

                    @empty
                        {{-- Kondisi ketika tidak ada guru --}}
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-success fs-1 mb-2">
                                    <i class="bi bi-check-circle"></i>
                                </div>

                                <div class="fw-semibold">
                                    Tidak Ada Guru yang Menunggu Konfirmasi
                                </div>

                                <div class="text-muted small mt-1">
                                    Semua jadwal yang melewati batas absensi
                                    sudah memiliki catatan absensi atau belum
                                    mencapai batas waktu.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>
    </div>
</div>

@endsection
