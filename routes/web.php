<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CounselingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\Master;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SpkController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\TeacherAttendanceController;
use App\Http\Controllers\ViolationController;
use App\Http\Controllers\WaliController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

    // ---------------------------------------------------------------- Admin
    Route::middleware('role:admin')->group(function () {
        Route::prefix('master')->name('master.')->group(function () {
            foreach ([
                'guru' => Master\GuruController::class, 'siswa' => Master\SiswaController::class, 'kelas' => Master\KelasController::class,
                'jurusan' => Master\JurusanController::class, 'mapel' => Master\MapelController::class, 'tahun-ajaran' => Master\TahunAjaranController::class,
                'semester' => Master\SemesterController::class, 'wali-kelas' => Master\WaliKelasController::class, 'keanggotaan' => Master\KeanggotaanController::class,
                'jadwal' => Master\JadwalController::class, 'akun' => Master\AkunController::class,
                'prestasi-jenis' => Master\JenisPrestasiController::class, 'pelanggaran-jenis' => Master\JenisPelanggaranController::class,
            ] as $slug => $controller) {
                Route::resource($slug, $controller)->parameters([$slug => 'id']);
            }
        });
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('pengaturan.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('pengaturan.update');
        Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('log.index');
        Route::get('/absensi-siswa/perubahan', [StudentAttendanceController::class, 'perubahan'])->name('absensi-siswa.perubahan');
        Route::post('/izin/{leave}/review', [LeaveRequestController::class, 'review'])->name('izin.review');
        Route::get(
            '/absensi-guru/monitoring',
            [TeacherAttendanceController::class, 'monitoring']
        )->name('absensi-guru.monitoring');

        Route::post(
            '/absensi-guru/monitoring/{schedule}/status',
            [TeacherAttendanceController::class, 'updateMonitoringStatus']
        )->name('absensi-guru.monitoring.status');
    });

    // --------------------------------------------------------- Guru / Wali Kelas
    Route::middleware('role:guru,wali_kelas')->group(function () {
        Route::get('/absensi-guru', [TeacherAttendanceController::class, 'index'])->name('absensi-guru.index');
        Route::get('/absensi-guru/jadwal/{schedule}', [TeacherAttendanceController::class, 'create'])->name('absensi-guru.create');
        Route::post('/absensi-guru/jadwal/{schedule}', [TeacherAttendanceController::class, 'store'])->name('absensi-guru.store');
        Route::post('/absensi-guru/jadwal/{schedule}/mulai', [TeacherAttendanceController::class, 'mulai'])->name('absensi-guru.mulai');
        Route::post('/absensi-guru/jadwal/{schedule}/selesai', [TeacherAttendanceController::class, 'selesai'])->name('absensi-guru.selesai');

        Route::get('/izin/create', [LeaveRequestController::class, 'create'])->name('izin.create');
        Route::post('/izin', [LeaveRequestController::class, 'store'])->name('izin.store');
        Route::delete('/izin/{leave}', [LeaveRequestController::class, 'destroy'])->name('izin.destroy');

        Route::get('/absensi-siswa', [StudentAttendanceController::class, 'index'])->name('absensi-siswa.index');
        Route::get('/absensi-siswa/jadwal/{schedule}', [StudentAttendanceController::class, 'form'])->name('absensi-siswa.form');
        Route::post('/absensi-siswa/jadwal/{schedule}', [StudentAttendanceController::class, 'store'])->name('absensi-siswa.store');

        Route::get('/nilai', [GradeController::class, 'index'])->name('nilai.index');
        Route::post('/nilai/komponen', [GradeController::class, 'komponenStore'])->name('nilai.komponen.store');
        Route::delete('/nilai/komponen/{component}', [GradeController::class, 'komponenDestroy'])->name('nilai.komponen.destroy');
        Route::get('/nilai/komponen/{component}/input', [GradeController::class, 'input'])->name('nilai.input');
        Route::post('/nilai/komponen/{component}/simpan', [GradeController::class, 'simpan'])->name('nilai.simpan');
    });

    Route::middleware('role:wali_kelas')->prefix('wali')->name('wali.')->group(function () {
        Route::get('/kelas', [WaliController::class, 'kelas'])->name('kelas');
        Route::get('/perilaku', [WaliController::class, 'perilaku'])->name('perilaku');
        Route::post('/perilaku', [WaliController::class, 'perilakuSimpan'])->name('perilaku.simpan');
    });

    // ------------------------------------------------- Admin + Guru + Wali (+BK)
    Route::middleware('role:admin,guru,wali_kelas')->group(function () {
        Route::get('/absensi-guru/riwayat', [TeacherAttendanceController::class, 'riwayat'])->name('absensi-guru.riwayat');
        Route::get('/absensi-guru/foto/{attendance}', [TeacherAttendanceController::class, 'foto'])->name('absensi-guru.foto');
        Route::get('/izin', [LeaveRequestController::class, 'index'])->name('izin.index');
        Route::get('/izin/{leave}/lampiran', [LeaveRequestController::class, 'lampiran'])->name('izin.lampiran');
        Route::get('/nilai/rekap', [GradeController::class, 'rekap'])->name('nilai.rekap');
    });

    Route::middleware('role:admin,guru,wali_kelas,guru_bk')->group(function () {
        Route::get('/absensi-siswa/riwayat', [StudentAttendanceController::class, 'riwayat'])->name('absensi-siswa.riwayat');
        Route::get('/absensi-siswa/rekap', [StudentAttendanceController::class, 'rekap'])->name('absensi-siswa.rekap');
        Route::get('/nilai/siswa/{student}', [GradeController::class, 'siswa'])->name('nilai.siswa');

        Route::get('/prestasi/{prestasi}/bukti', [AchievementController::class, 'bukti'])->name('prestasi.bukti');
        Route::resource('prestasi', AchievementController::class)->except('show')->parameters(['prestasi' => 'prestasi']);
        Route::get('/pelanggaran/siswa/{student}', [ViolationController::class, 'siswa'])->name('pelanggaran.siswa');
        Route::get('/pelanggaran/{pelanggaran}/bukti', [ViolationController::class, 'bukti'])->name('pelanggaran.bukti');
        Route::resource('pelanggaran', ViolationController::class)->except('show')->parameters(['pelanggaran' => 'pelanggaran']);

        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{type}', [ReportController::class, 'show'])->name('laporan.show');
        Route::get('/laporan/{type}/cetak', [ReportController::class, 'cetak'])->name('laporan.cetak');
        Route::get('/laporan/{type}/excel', [ReportController::class, 'excel'])->name('laporan.excel');
        Route::get('/laporan/{type}/pdf', [ReportController::class, 'pdf'])->name('laporan.pdf');
    });

    // Konseling: Admin, Guru BK, Wali Kelas (wali hanya baca ringkasan; dibatasi policy)
    Route::middleware('role:admin,guru_bk,wali_kelas')->group(function () {
        Route::resource('konseling', CounselingController::class)->parameters(['konseling' => 'konseling']);
    });

    // SPK SAW: Admin & Guru BK (BK hanya skema konseling; dibatasi policy)
    Route::middleware('role:admin,guru_bk')->prefix('spk')->name('spk.')->group(function () {
        Route::get('/', [SpkController::class, 'index'])->name('index');
        Route::post('/periode', [SpkController::class, 'periodeStore'])->name('periode.store');
        Route::get('/periode/{period}', [SpkController::class, 'periode'])->name('periode.show');
        Route::post('/periode/{period}/hitung', [SpkController::class, 'hitung'])->name('hitung');
        Route::get('/run/{run}', [SpkController::class, 'run'])->name('run');
        Route::get('/hasil/{result}', [SpkController::class, 'hasil'])->name('hasil');
        Route::post('/run/{run}/ajukan', [SpkController::class, 'ajukan'])->name('ajukan');
        Route::post('/run/{run}/putusan', [SpkController::class, 'putusan'])->name('putusan');
        Route::get('/skema/{scheme}/kriteria', [SpkController::class, 'kriteria'])->name('kriteria');
        Route::put('/skema/{scheme}/kriteria', [SpkController::class, 'kriteriaUpdate'])->name('kriteria.update');
    });

    // ------------------------------------------------------------------ Siswa
    Route::middleware('role:siswa')->prefix('saya')->name('siswa.')->group(function () {
        Route::get('/profil', [StudentPortalController::class, 'profil'])->name('profil');
        Route::get('/jadwal', [StudentPortalController::class, 'jadwal'])->name('jadwal');
        Route::get('/kehadiran', [StudentPortalController::class, 'kehadiran'])->name('kehadiran');
        Route::get('/prestasi', [StudentPortalController::class, 'prestasi'])->name('prestasi');
        Route::get('/nilai', [GradeController::class, 'siswa'])->name('nilai');
        Route::get('/pelanggaran', [ViolationController::class, 'siswa'])->name('pelanggaran');
    });
});
