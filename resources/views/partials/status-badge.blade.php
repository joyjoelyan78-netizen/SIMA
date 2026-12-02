@php
    $map = ['hadir' => 'success', 'terlambat' => 'warning', 'sakit' => 'info', 'izin' => 'primary', 'alfa' => 'danger',
        'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'draft' => 'secondary', 'calculated' => 'info',
        'pending_approval' => 'warning', 'baru' => 'danger', 'proses' => 'warning', 'selesai' => 'success',
        'ringan' => 'info', 'sedang' => 'warning', 'berat' => 'danger'];
    $labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'pending_approval' => 'Menunggu Persetujuan', 'calculated' => 'Calculated', 'draft' => 'Draft'];
@endphp
<span class="badge bg-{{ $map[$s] ?? 'secondary' }}">{{ $labels[$s] ?? ucfirst($s) }}</span>
