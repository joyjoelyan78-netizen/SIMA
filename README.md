# SIMA — Sistem Informasi Manajemen Akademik

Aplikasi web sekolah (SMA/SMK) berbasis **Laravel 12** (PHP 8.2+), MySQL/MariaDB, Blade, Bootstrap 5, dan Chart.js.
Paket ini adalah **source code yang ditimpa ke project Laravel baru** (bukan project lengkap): tidak berisi `vendor`, `node_modules`, `.env`, maupun `composer.json`.

> **Status jujur:** seluruh kode ditulis dan diperiksa sintaksnya (`php -l`), serta audit statis nama route/view/model/relasi sudah dilakukan.
> Logika murni (SAW, Haversine, nilai akhir) diuji dengan runner mini. Namun **aplikasi belum pernah dijalankan di atas Laravel** (Composer/Packagist tidak
> dapat diakses di lingkungan pembuatan), sehingga `migrate --seed`, feature test, ekspor Excel/PDF, serta alur GPS/kamera di browser **belum teruji**.
> Lihat bagian *Status & Keterbatasan* di bawah dan `BUILD_PROGRESS.md`.

## 1. Fitur ringkas
- 5 peran: Admin, Guru, Siswa, Wali Kelas, Guru BK — otorisasi di server (middleware `role`, Policy, pemeriksaan kepemilikan data).
- Master data: guru, siswa, kelas, jurusan, mapel, tahun ajaran, semester, wali kelas, keanggotaan kelas, akun, jadwal (cek bentrok), pengaturan sekolah.
- Absensi guru: GPS (Haversine, radius & akurasi dapat diatur) + foto kamera (`getUserMedia`, bukan upload galeri), terlambat > 15 menit, cegah ganda per jadwal,
  konfirmasi mulai & selesai mengajar **terpisah**, pengajuan izin/sakit + persetujuan admin.
- Absensi siswa diinput guru (massal, tandai semua hadir, cari, filter), rekap harian/mingguan/bulanan/semester per siswa/kelas/mapel, log perubahan.
- Nilai (tugas, kuis, UH, UTS, UAS; bobot diatur admin), rekap, peringkat, grafik, cetak.
- Prestasi, pelanggaran (poin snapshot), konseling (catatan rahasia dibatasi), nilai perilaku oleh wali kelas.
- 3 modul SPK SAW (siswa terbaik, guru terbaik, rekomendasi BK) dengan matriks keputusan, normalisasi, perkalian bobot, ranking, snapshot kriteria/bobot,
  riwayat, status Draft → Calculated → Pending Approval → Approved/Rejected.
- Dashboard per peran, laporan (web, cetak, Excel, PDF), log aktivitas, halaman error 403/404/419/500/503.

## 2. Langkah instalasi (Laragon, Windows)
1. **Buat project Laravel 12 baru** (Terminal Laragon):
   ```
   composer create-project laravel/laravel sima "^12.0"
   cd sima
   ```
2. **Ekstrak ZIP ini ke folder `sima`** dan pilih **Replace/Overwrite** bila diminta
   (menimpa `bootstrap/app.php`, `bootstrap/providers.php`, `routes/web.php`, migration users, `DatabaseSeeder`, `UserFactory`, `ExampleTest`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`, `.env.example`).
3. **Buat database** `sima` di Laragon (MySQL → HeidiSQL/phpMyAdmin), collation `utf8mb4_unicode_ci`.
4. **Atur `.env`**: salin `.env.example` menjadi `.env`, sesuaikan `DB_*` (Laragon default: user `root`, password kosong).
5. **Instal dependensi tambahan untuk ekspor** (lihat bagian 3):
   ```
   composer require maatwebsite/excel barryvdh/laravel-dompdf
   ```
6. `composer install` (jika belum) lalu `php artisan key:generate`.
7. `php artisan storage:link`
8. `php artisan migrate --seed` (aman diulang untuk seeder; gunakan `php artisan migrate:fresh --seed` untuk mengulang dari nol).
9. **Tidak perlu** `npm install`/`npm run build` — Bootstrap, Bootstrap Icons, dan Chart.js sudah ada di `public/vendor` (bekerja offline).
10. `php artisan serve` → buka <http://localhost:8000> (atau `http://sima.test` lewat Laragon).
11. Login memakai akun demo (bagian 4).
12. **GPS & kamera** hanya berfungsi di **HTTPS atau `localhost`/`127.0.0.1`**. Dengan Laragon (`sima.test`) aktifkan SSL (Menu → Apache/Nginx → SSL → Enabled) atau akses lewat `http://localhost:8000`.
    Dari HP lewat IP jaringan (`http://192.168.x.x`) browser akan **memblokir** GPS/kamera; gunakan HTTPS (mis. tunnel/ngrok atau sertifikat lokal).

## 3. Dependensi tambahan
| Paket | Fungsi | Perintah |
|---|---|---|
| `maatwebsite/excel` (^3.1) | Ekspor Excel | `composer require maatwebsite/excel` |
| `barryvdh/laravel-dompdf` (^3) | Ekspor PDF | `composer require barryvdh/laravel-dompdf` |

Ekstensi PHP yang dibutuhkan: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `gd`, `zip`, `xml` (aktifkan di Laragon: Menu → PHP → Extensions).
Tanpa kedua paket tersebut aplikasi tetap berjalan; tombol Excel/PDF menampilkan pesan perintah instalasi, sedangkan **Cetak** (browser) selalu tersedia.

## 4. Akun demo
| Peran | Username | Kata sandi |
|---|---|---|
| Admin | `admin` | `Admin@12345` |
| Guru (10 akun; guru01–guru05 juga **Wali Kelas**) | `guru01` … `guru10` | `Guru@12345` |
| Guru BK | `bk01`, `bk02` | `Bk@12345` |
| Siswa (100 akun, NIS) | `20260001` … `20260100` | `Siswa@12345` |

Wali kelas: guru01 → X RPL 1, guru02 → X RPL 2, guru03 → XI RPL 1, guru04 → XI RPL 2, guru05 → XII RPL 1. (XII RPL 2 sengaja belum punya wali kelas agar dapat dicoba lewat menu *Wali Kelas*.)
Guru ke-*n* mengampu mata pelajaran ke-*n* (Matematika, B. Indonesia, B. Inggris, Pancasila, PJOK, Pemrograman Dasar, Basis Data, Pemrograman Web, Sistem Komputer, Desain Grafis).
**Ganti seluruh kata sandi demo sebelum dipakai sungguhan.**

## 5. Data demo
- Tahun ajaran 2026/2027, semester Ganjil aktif; 6 kelas RPL; 10 mapel; jadwal 2 pertemuan/mapel/kelas tanpa bentrok (blok 90 menit, Senin–Sabtu).
- Absensi guru & siswa ± 8 minggu terakhir (hingga hari ini), nilai 60–98, prestasi, pelanggaran (sebagian siswa tanpa pelanggaran), konseling, evaluasi guru, nilai perilaku.
- **Absensi guru demo bertanda `DEMO`** (kolom `is_demo`); foto = placeholder `DEMO.svg` (`storage/app/private/demo/DEMO.svg`); koordinat sekolah demo **bukan lokasi nyata** — ubah di *Pengaturan*.
- Dua siswa (urutan 98 & 99) sengaja tanpa nilai perilaku → tampil **Tidak Lengkap** di SPK.
- Seeder memakai `insertOrIgnore`/`updateOrCreate` + unique key sehingga aman dijalankan berulang.
- Data absensi demo bergantung pada tanggal menjalankan seeder (jendela 56 hari ke belakang, dibatasi rentang semester 13 Jul – 19 Des 2026).

## 6. Cara memakai SPK
Menu **SPK SAW** (Admin; Guru BK hanya skema konseling) → buat/buka periode (sudah ada 3 periode draft untuk semester aktif) → **Hitung SAW** → lihat matriks → **Ajukan Persetujuan** → pejabat berwenang **Setujui/Tolak**.
- Bobot dapat diubah (ikon slider) dan wajib total 100%; hasil lama memakai snapshot bobot.
- Kandidat dengan data kosong ditandai *tidak lengkap* dan tidak dihitung.
- Konversi skor:
  - **Siswa terbaik** — Akademik: rata-rata nilai akhir mapel; Kehadiran: % hadir; Kedisiplinan = 100 − total poin pelanggaran (min 0); Prestasi = total poin (maks 100; tanpa catatan = 0 yang valid); Perilaku: skor wali kelas.
  - **Guru terbaik** — Kehadiran: (hadir+terlambat)/catatan; Ketepatan waktu: hadir tepat waktu/kehadiran; Penyelesaian: sesi dikonfirmasi mulai & selesai/kehadiran; Administrasi & Kinerja: evaluasi (0–100).
  - **Konseling (risiko 0–100, tinggi = berisiko)** — Ketidakhadiran = (alfa + 0,5×(sakit+izin))/total×100×4 (maks 100); Keterlambatan = terlambat/hadir×100×4 (maks 100); Pelanggaran = poin (maks 100); Penurunan akademik = (rata-rata paruh awal − paruh akhir nilai semester)×10 (0–100); Tugas tidak selesai = tugas tanpa nilai/seluruh tugas×100.
- Hasil SPK adalah **rekomendasi pendukung keputusan**, bukan keputusan/sanksi otomatis.

## 7. Struktur & keamanan singkat
- `app/Http/Controllers/Master/*` — CRUD master berbasis konfigurasi (`MasterController`), semua di bawah `role:admin`.
- `app/Services/SawCalculator.php` — kalkulator SAW murni (diuji unit); `SpkService` / `SpkDataService` — pengambilan data & penyimpanan hasil.
- `app/Policies/*` — kepemilikan data (cegah IDOR). Foto absensi, bukti prestasi/pelanggaran, dan lampiran izin disimpan di disk **privat** dan disajikan lewat route terotorisasi.
- Password di-hash (bcrypt), CSRF aktif, validasi server-side, rate-limit login (5 percobaan/menit), mass-assignment dilindungi `$fillable`, log aktivitas penting.
- Foto absensi dikirim sebagai JPEG dari kamera, divalidasi ulang di server (tipe, ukuran ≤ 2 MB).

## 8. Menjalankan tes
```
php artisan test
```
`tests/Unit` (SAW, Haversine, nilai akhir) tidak butuh database. `tests/Feature` memakai SQLite memori bawaan `phpunit.xml` dan menjalankan seeder demo.
Beberapa tes absensi otomatis *skipped* bila hari pengujian tidak memiliki jadwal (Minggu) atau di luar semester.

## 9. Status & Keterbatasan (jujur)
- **Belum dijalankan di Laravel**: tidak ada `migrate`, seeder, atau `php artisan test` yang dieksekusi. Kemungkinan ada galat kecil saat pertama kali dijalankan; laporkan pesan galatnya untuk diperbaiki.
- Ekspor Excel/PDF membutuhkan paket tambahan dan belum teruji.
- Alur GPS/kamera diuji hanya secara logika server; perilaku browser/perangkat belum diuji.
- Absensi guru terikat ke **jadwal** (satu absensi per jadwal per hari), bukan absensi harian tunggal.
- Perbaikan absensi siswa oleh guru dibatasi `student_edit_window_hours` (default 24 jam); admin tidak dibatasi.
- Penyederhanaan: Guru BK/Admin memegang persetujuan SPK konseling; tidak ada pemisahan peran penyetuju bertingkat. Tidak ada fitur reset kata sandi lewat email.
- Konseling oleh Admin: admin dapat melihat/ubah, tetapi pembuatan catatan baru mensyaratkan akun Guru BK.
- Penghapusan master data memakai soft delete dan ditolak bila masih dipakai tabel lain.


