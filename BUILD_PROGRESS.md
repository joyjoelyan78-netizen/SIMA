# BUILD_PROGRESS — SIMA

Status akhir sesi pembuatan. Pengerjaan berurutan sesuai tahap permintaan.

| Tahap | Isi | Status |
|---|---|---|
| 1 | Arsitektur, skema, model, relasi | Selesai |
| 2 | Migration (5 file, 37 tabel), 39 model, seeder (8 file) | Selesai (belum dijalankan di Laravel) |
| 3 | Auth, role, middleware, 9 policy | Selesai |
| 4 | Layout, sidebar, topbar, dashboard 5 peran, error page | Selesai |
| 5 | Controller, Form Request, service, routes | Selesai (3 Form Request; sisanya validasi inline) |
| 6 | Absensi guru GPS + kamera, izin | Selesai (belum diuji di browser) |
| 7 | Absensi siswa oleh guru, rekap, log perubahan | Selesai |
| 8 | Nilai, prestasi, pelanggaran, konseling, perilaku | Selesai |
| 9 | 3 modul SPK SAW | Selesai |
| 10 | Laporan, ekspor, log, pengaturan | Selesai (Excel/PDF butuh paket tambahan) |
| 11 | Pengujian otomatis | Test ditulis; **hanya unit murni yang dijalankan** (mini-runner, 29 asersi lolos). Feature test belum dijalankan |
| 12 | Audit | Audit statis: lint PHP semua file, nama route vs pemanggilan, view vs pemanggilan, model & relasi — tanpa temuan tersisa |

## Pemeriksaan yang benar-benar dijalankan
- `php -l` pada seluruh file PHP.
- Simulasi algoritma jadwal (120 sesi ditempatkan tanpa bentrok).
- Uji murni SawCalculator, GeoService, GradeCalculator.
- Skrip audit: semua `route('...')` di view/controller terdaftar; semua `view('...')`, `@include`, `@extends` ada; semua kelas model & relasi yang dipakai ada.

## Belum dijalankan / belum teruji
- `php artisan migrate --seed`, `php artisan test` (butuh Laravel + Composer).
- Ekspor Excel/PDF, GPS/kamera di browser, tampilan responsif di perangkat nyata.

## Catatan
- Form Request nyata: LoginRequest, TeacherAttendanceRequest, ProfileUpdateRequest. Modul lain memakai validasi inline (`$request->validate` / `rules()` pada kerangka master).
