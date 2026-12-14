@php
    $u = auth()->user();
    $r = $u->roleName();
    $menu = [];
    $menu[] = ['t' => 'Utama'];
    $menu[] = ['Dashboard', 'dashboard', 'bi-speedometer2', 'dashboard'];

    if ($r === 'admin') {
        $menu[] = ['t' => 'Master Data'];
        foreach ([['Guru','guru','bi-person-badge'],['Siswa','siswa','bi-people'],['Kelas','kelas','bi-door-open'],['Jurusan','jurusan','bi-diagram-3'],['Mata Pelajaran','mapel','bi-book'],['Tahun Ajaran','tahun-ajaran','bi-calendar3'],['Semester','semester','bi-calendar2-week'],['Wali Kelas','wali-kelas','bi-person-check'],['Keanggotaan Kelas','keanggotaan','bi-person-lines-fill'],['Jadwal Mengajar','jadwal','bi-clock-history'],['Akun Pengguna','akun','bi-shield-lock']] as [$l,$s,$i]) {
            $menu[] = [$l, 'master.'.$s.'.index', $i, 'master.'.$s.'.*'];
        }
    }
    if (in_array($r, ['guru','wali_kelas'])) {
        $menu[] = ['t' => 'Mengajar'];
        $menu[] = ['Jadwal & Absensi Saya', 'absensi-guru.index', 'bi-geo-alt', 'absensi-guru.index'];
        $menu[] = ['Riwayat Absensi Saya', 'absensi-guru.riwayat', 'bi-clock', 'absensi-guru.riwayat'];
        $menu[] = ['Absensi Siswa', 'absensi-siswa.index', 'bi-clipboard-check', 'absensi-siswa.index'];
        $menu[] = ['Pengajuan Izin/Sakit', 'izin.index', 'bi-envelope-paper', 'izin.*'];
        $menu[] = ['Nilai Akademik', 'nilai.index', 'bi-journal-text', 'nilai.index'];
    }
    if ($r === 'wali_kelas') {
        $menu[] = ['t' => 'Wali Kelas'];
        $menu[] = ['Kelas Saya', 'wali.kelas', 'bi-people', 'wali.kelas'];
        $menu[] = ['Nilai Perilaku', 'wali.perilaku', 'bi-emoji-smile', 'wali.perilaku'];
    }
    if ($r === 'admin') {
        $menu[] = ['t' => 'Absensi'];
        $menu[] = ['Monitoring Absensi Guru', 'absensi-guru.monitoring', 'bi-person-exclamation', 'absensi-guru.monitoring'];
        $menu[] = ['Absensi Guru', 'absensi-guru.riwayat', 'bi-geo-alt', 'absensi-guru.riwayat'];
        $menu[] = ['Pengajuan Izin Guru', 'izin.index', 'bi-envelope-paper', 'izin.*'];
        $menu[] = ['Riwayat Absensi Siswa', 'absensi-siswa.riwayat', 'bi-clipboard-check', 'absensi-siswa.riwayat'];
        $menu[] = ['Rekap Absensi Siswa', 'absensi-siswa.rekap', 'bi-bar-chart', 'absensi-siswa.rekap'];
        $menu[] = ['Perubahan Absensi', 'absensi-siswa.perubahan', 'bi-clock-history', 'absensi-siswa.perubahan'];
        $menu[] = ['t' => 'Akademik'];
        $menu[] = ['Rekap Nilai', 'nilai.rekap', 'bi-journal-text', 'nilai.rekap'];
    }
    if (in_array($r, ['guru','wali_kelas'])) {
        $menu[] = ['Rekap Absensi Siswa', 'absensi-siswa.rekap', 'bi-bar-chart', 'absensi-siswa.rekap'];
    }
    if ($r === 'guru_bk') {
        $menu[] = ['t' => 'Bimbingan Konseling'];
        $menu[] = ['Data Konseling', 'konseling.index', 'bi-chat-heart', 'konseling.*'];
        $menu[] = ['Rekap Absensi Siswa', 'absensi-siswa.rekap', 'bi-bar-chart', 'absensi-siswa.rekap'];
    }
    if ($r !== 'siswa') {
        $menu[] = ['t' => 'Kesiswaan'];
        $menu[] = ['Prestasi', 'prestasi.index', 'bi-trophy', 'prestasi.*'];
        $menu[] = ['Pelanggaran', 'pelanggaran.index', 'bi-exclamation-octagon', 'pelanggaran.*'];
        if ($r === 'admin') {
            $menu[] = ['Konseling', 'konseling.index', 'bi-chat-heart', 'konseling.*'];
            $menu[] = ['Jenis Prestasi', 'master.prestasi-jenis.index', 'bi-award', 'master.prestasi-jenis.*'];
            $menu[] = ['Jenis Pelanggaran', 'master.pelanggaran-jenis.index', 'bi-list-check', 'master.pelanggaran-jenis.*'];
        }
    }
    if (in_array($r, ['admin', 'guru_bk'])) {
        $menu[] = ['t' => 'Sistem Pendukung Keputusan'];
        $menu[] = ['SPK SAW', 'spk.index', 'bi-calculator', 'spk.*'];
    }
    if ($r === 'siswa') {
        $menu[] = ['t' => 'Data Saya'];
        $menu[] = ['Profil', 'siswa.profil', 'bi-person', 'siswa.profil'];
        $menu[] = ['Jadwal Pelajaran', 'siswa.jadwal', 'bi-calendar-week', 'siswa.jadwal'];
        $menu[] = ['Riwayat Kehadiran', 'siswa.kehadiran', 'bi-clipboard-check', 'siswa.kehadiran'];
        $menu[] = ['Nilai', 'siswa.nilai', 'bi-journal-text', 'siswa.nilai'];
        $menu[] = ['Prestasi', 'siswa.prestasi', 'bi-trophy', 'siswa.prestasi'];
        $menu[] = ['Pelanggaran', 'siswa.pelanggaran', 'bi-exclamation-octagon', 'siswa.pelanggaran'];
    } else {
        $menu[] = ['t' => 'Laporan & Sistem'];
        $menu[] = ['Laporan', 'laporan.index', 'bi-file-earmark-bar-graph', 'laporan.*'];
        if ($r === 'admin') {
            $menu[] = ['Log Aktivitas', 'log.index', 'bi-activity', 'log.*'];
            $menu[] = ['Pengaturan', 'pengaturan.edit', 'bi-gear', 'pengaturan.*'];
        }
    }
@endphp
<nav class="nav flex-column" aria-label="Navigasi">
    @foreach($menu as $m)
        @if(isset($m['t']))
            <div class="nav-title">{{ $m['t'] }}</div>
        @else
            @php($isActive = request()->routeIs($m[3] ?? $m[1]))
            <a class="nav-link {{ $isActive ? 'active' : '' }}" href="{{ route($m[1]) }}" @if($isActive) aria-current="page" @endif><i class="bi {{ $m[2] }}"></i><span>{{ $m[0] }}</span></a>
        @endif
    @endforeach
</nav>
