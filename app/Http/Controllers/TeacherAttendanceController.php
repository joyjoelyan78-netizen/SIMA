<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeacherAttendanceRequest;
use App\Models\SchoolSetting;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingConfirmation;
use App\Models\TeachingSchedule;
use App\Models\Semester;
use App\Services\ActivityLogger;
use App\Services\GeoService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Auth;

class TeacherAttendanceController extends Controller
{
    /**
     * Mengambil waktu sekarang.
     * Simulasi waktu hanya aktif pada environment local.
     */
    private function attendanceNow(): Carbon
    {
        if (app()->environment('local')) {
            $simulatedTime = env('SIMA_ATTENDANCE_TEST_NOW');

            if ($simulatedTime) {
                return Carbon::parse(
                    $simulatedTime,
                    config('app.timezone')
                );
            }
        }

        return Carbon::now(config('app.timezone'));
    }

    /**
     * Mengambil waktu mulai mengajar yang sebenarnya.
     *
     * Contoh:
     * Jadwal 07:00 berarti waktu mulai mengajar adalah 07:00.
     */
    private function teachingStart(
        Carbon $today,
        TeachingSchedule $schedule
    ): Carbon {
        return Carbon::parse(
            $today->toDateString() . ' ' . $schedule->start_time,
            config('app.timezone')
        );
    }

    /**
     * Waktu absensi mulai dibuka.
     *
     * Absensi dibuka 15 menit sebelum jam mengajar.
     *
     * Contoh:
     * Jadwal 07:00 berarti absensi dibuka pukul 06:45.
     */
    private function attendanceOpensAt(Carbon $teachingStart): Carbon
    {
        return $teachingStart->copy()->subMinutes(15);
    }

    /**
     * Batas akhir absensi.
     *
     * Batas dihitung dari jam mengajar sebenarnya,
     * BUKAN dari waktu absensi dibuka.
     *
     * Contoh:
     * Jadwal 07:00:
     * - 07:30:00 masih diterima.
     * - 07:30:59 masih diterima.
     * - 07:31:00 ditolak.
     */
    private function attendanceDeadline(Carbon $teachingStart): Carbon
    {
        return $teachingStart->copy()->addMinutes(31);
    }

    /**
     * Halaman jadwal dan absensi guru.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user->canTeach(),
            403,
            'Halaman ini hanya untuk guru.'
        );

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        $sem = Semester::where('is_active', true)->first();

        $schedules = TeachingSchedule::with([
            'subject',
            'schoolClass',
        ])
            ->where('teacher_id', $user->teacher->id)
            ->where('semester_id', $sem?->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        $att = TeacherAttendance::where(
            'teacher_id',
            $user->teacher->id
        )
            ->whereDate('date', $today)
            ->get()
            ->keyBy('teaching_schedule_id');

        $conf = TeachingConfirmation::where(
            'teacher_id',
            $user->teacher->id
        )
            ->whereDate('date', $today)
            ->get()
            ->keyBy('teaching_schedule_id');

        return view('absensi.guru-index', [
            'schedules' => $schedules,
            'todayDow' => $today->dayOfWeekIso,
            'att' => $att,
            'conf' => $conf,
            'today' => $today,
            'settings' => SchoolSetting::current(),
        ]);
    }

    /**
     * Menampilkan form absensi datang.
     */
    public function create(
        Request $request,
        TeachingSchedule $schedule
    ): View|RedirectResponse {
        $this->authorize('manage', $schedule);

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        // Pastikan hari ini sesuai dengan hari jadwal.
        if ((int) $schedule->day_of_week !== $today->dayOfWeekIso) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Absensi hanya dapat dilakukan pada hari jadwal tersebut.'
                );
        }

        // Ambil jam mengajar yang sebenarnya.
        $teachingStart = $this->teachingStart($today, $schedule);

        // Absensi dibuka 15 menit sebelum jam mengajar.
        $attendanceOpensAt = $this->attendanceOpensAt($teachingStart);

        // Batas akhir tetap dihitung dari jam mengajar.
        $attendanceDeadline = $this->attendanceDeadline($teachingStart);

        // Tolak jika absensi belum dibuka.
        if ($now->lt($attendanceOpensAt)) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Absensi belum dibuka. Anda baru dapat melakukan absensi mulai pukul ' .
                    $attendanceOpensAt->format('H:i') . '.'
                );
        }

        // Tolak jika sudah melewati batas akhir.
        if ($now->gte($attendanceDeadline)) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Waktu absensi datang sudah berakhir. Batas terakhir adalah ' .
                    $attendanceDeadline->copy()->subSecond()->format('H:i:s') . '.'
                );
        }

        // Cek apakah absensi untuk jadwal ini sudah tercatat.
        $alreadyAttended = TeacherAttendance::where(
            'teacher_id',
            $schedule->teacher_id
        )
            ->where('teaching_schedule_id', $schedule->id)
            ->whereDate('date', $today)
            ->exists();

        if ($alreadyAttended) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Anda sudah melakukan absensi untuk jadwal ini.'
                );
        }

        $schedule->load([
            'subject',
            'schoolClass',
        ]);

        return view('absensi.guru-create', [
            'schedule' => $schedule,
            'settings' => SchoolSetting::current(),

            // Dipertahankan untuk kompatibilitas dengan Blade lama.
            'attendanceStart' => $attendanceOpensAt,

            // Variabel waktu yang lebih jelas.
            'attendanceOpensAt' => $attendanceOpensAt,
            'teachingStart' => $teachingStart,
            'attendanceDeadline' => $attendanceDeadline,
        ]);
    }

    /**
     * Menyimpan absensi datang guru.
     */
    public function store(
        TeacherAttendanceRequest $request,
        TeachingSchedule $schedule
    ): RedirectResponse {
        $this->authorize('manage', $schedule);

        $settings = SchoolSetting::current();

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        // Pastikan hari ini sesuai dengan hari jadwal.
        if ((int) $schedule->day_of_week !== $today->dayOfWeekIso) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Absensi hanya dapat dilakukan pada hari jadwal tersebut.'
                );
        }

        // Ambil jam mengajar yang sebenarnya.
        $teachingStart = $this->teachingStart($today, $schedule);

        // Absensi dibuka 15 menit sebelum jam mengajar.
        $attendanceOpensAt = $this->attendanceOpensAt($teachingStart);

        // Batas akhir dihitung dari jam mengajar sebenarnya.
        $attendanceDeadline = $this->attendanceDeadline($teachingStart);

        // Validasi waktu buka absensi.
        // Tetap diperiksa di server meskipun request dikirim langsung.
        if ($now->lt($attendanceOpensAt)) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Absensi belum dibuka. Anda baru dapat melakukan absensi mulai pukul ' .
                    $attendanceOpensAt->format('H:i') . '.'
                );
        }

        // Validasi batas akhir absensi.
        if ($now->gte($attendanceDeadline)) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Waktu absensi datang sudah berakhir. Batas terakhir adalah ' .
                    $attendanceDeadline->copy()->subSecond()->format('H:i:s') . '.'
                );
        }

        // Cek apakah absensi sudah tercatat.
        $alreadyAttended = TeacherAttendance::where(
            'teacher_id',
            $schedule->teacher_id
        )
            ->where('teaching_schedule_id', $schedule->id)
            ->whereDate('date', $today)
            ->exists();

        if ($alreadyAttended) {
            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Anda sudah melakukan absensi untuk jadwal ini.'
                );
        }

        $data = $request->validated();

        // Validasi koordinat sekolah.
        if (
            $settings->latitude === null ||
            $settings->longitude === null
        ) {
            return back()->with(
                'error',
                'Koordinat sekolah belum diatur oleh admin.'
            );
        }

        // Validasi akurasi GPS.
        if (
            (float) $data['accuracy'] >
            $settings->max_gps_accuracy_m
        ) {
            return back()->with(
                'error',
                "Akurasi GPS terlalu buruk ({$data['accuracy']} m, maksimal {$settings->max_gps_accuracy_m} m)."
            );
        }

        // Validasi jarak dari sekolah.
        $distance = GeoService::haversine(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $settings->latitude,
            (float) $settings->longitude
        );

        if ($distance > $settings->attendance_radius_m) {
            return back()->with(
                'error',
                'Lokasi Anda di luar radius sekolah (' .
                round($distance) .
                ' m dari sekolah, maksimal ' .
                $settings->attendance_radius_m .
                ' m). Absensi ditolak.'
            );
        }

        // Validasi foto JPEG.
        $photoPrefix = 'data:image/jpeg;base64,';

        if (!str_starts_with($data['photo'], $photoPrefix)) {
            return back()->with(
                'error',
                'Foto tidak valid. Foto harus berasal dari kamera.'
            );
        }

        $binary = base64_decode(
            substr($data['photo'], strlen($photoPrefix)),
            true
        );

        if (
            $binary === false ||
            strlen($binary) > 2 * 1024 * 1024
        ) {
            return back()->with(
                'error',
                'Foto tidak valid (maksimal 2 MB).'
            );
        }

        $imageInfo = @getimagesizefromstring($binary);

        if (
            $imageInfo === false ||
            ($imageInfo['mime'] ?? '') !== 'image/jpeg'
        ) {
            return back()->with(
                'error',
                'Format foto harus JPEG.'
            );
        }

        // Hitung keterlambatan dari jam mengajar sebenarnya,
        // bukan dari waktu absensi dibuka.
        $lateMinutes = max(
            0,
            (int) $teachingStart->diffInMinutes($now, false)
        );

        // Toleransi keterlambatan mengikuti pengaturan sekolah.
        $late = $lateMinutes > $settings->late_tolerance_min;

        // Lokasi penyimpanan foto.
        $path = 'teacher-attendance/' .
            $today->format('Y/m') . '/' .
            $schedule->teacher_id . '-' .
            $schedule->id . '-' .
            $today->format('Ymd') . '-' .
            bin2hex(random_bytes(4)) .
            '.jpg';

        try {
            DB::transaction(function () use (
                $schedule,
                $today,
                $now,
                $data,
                $distance,
                $path,
                $binary,
                $late,
                $lateMinutes
            ) {
                $att = TeacherAttendance::create([
                    'teacher_id' => $schedule->teacher_id,
                    'teaching_schedule_id' => $schedule->id,
                    'date' => $today->toDateString(),

                    'checked_in_at' => $now,

                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'gps_accuracy_m' => $data['accuracy'],
                    'distance_m' => round($distance, 2),

                    'photo_path' => $path,

                    'status' => $late
                        ? 'terlambat'
                        : 'hadir',

                    'late_minutes' => $late
                        ? $lateMinutes
                        : 0,

                    'is_demo' => false,
                ]);

                Storage::disk('local')->put(
                    $path,
                    $binary
                );

                ActivityLogger::log(
                    'absen_guru',
                    'absensi-guru',
                    'Absensi datang guru (' .
                    ($late ? 'terlambat' : 'tepat waktu') .
                    ')',
                    $att
                );
            });
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);

            return redirect()
                ->route('absensi-guru.index')
                ->with(
                    'error',
                    'Absensi sudah tercatat atau terjadi kesalahan database.'
                );
        }

        return redirect()
            ->route('absensi-guru.index')
            ->with(
                'success',
                'Absensi berhasil. Jarak ke sekolah ' .
                round($distance) .
                ' m' .
                ($late
                    ? ", terlambat {$lateMinutes} menit."
                    : '.')
            );
    }

    /**
     * Konfirmasi mulai mengajar.
     */
    public function mulai(
        Request $request,
        TeachingSchedule $schedule
    ): RedirectResponse {
        $this->authorize('manage', $schedule);

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        // Pastikan absensi datang sudah tercatat.
        $attendance = TeacherAttendance::where(
            'teaching_schedule_id',
            $schedule->id
        )
            ->where('teacher_id', $schedule->teacher_id)
            ->whereDate('date', $today)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->first();

        if (!$attendance) {
            return back()->with(
                'error',
                'Lakukan absensi datang terlebih dahulu.'
            );
        }

        $c = TeachingConfirmation::firstOrCreate(
            [
                'teaching_schedule_id' => $schedule->id,
                'date' => $today->toDateString(),
            ],
            [
                'teacher_id' => $schedule->teacher_id,
                'started_at' => $now,
            ]
        );

        if (!$c->wasRecentlyCreated) {
            return back()->with(
                'error',
                'Konfirmasi mulai mengajar sudah tercatat.'
            );
        }

        ActivityLogger::log(
            'mulai_mengajar',
            'absensi-guru',
            'Konfirmasi mulai masuk kelas',
            $c
        );

        return back()->with(
            'success',
            'Konfirmasi mulai mengajar berhasil tercatat.'
        );
    }

    /**
     * Konfirmasi selesai mengajar.
     */
    public function selesai(
        Request $request,
        TeachingSchedule $schedule
    ): RedirectResponse {
        $this->authorize('manage', $schedule);

        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        $c = TeachingConfirmation::where(
            'teaching_schedule_id',
            $schedule->id
        )
            ->where('teacher_id', $schedule->teacher_id)
            ->whereDate('date', $today)
            ->first();

        if (!$c || !$c->started_at) {
            return back()->with(
                'error',
                'Konfirmasi mulai mengajar belum dilakukan.'
            );
        }

        if ($c->finished_at) {
            return back()->with(
                'error',
                'Konfirmasi selesai mengajar sudah tercatat.'
            );
        }

        $c->update([
            'finished_at' => $now,
            'notes' => $request->input('notes'),
        ]);

        ActivityLogger::log(
            'selesai_mengajar',
            'absensi-guru',
            'Konfirmasi selesai mengajar',
            $c
        );

        return back()->with(
            'success',
            'Konfirmasi selesai mengajar berhasil tercatat.'
        );
    }

    
    /**
     * Monitoring absensi guru untuk admin.
     *
     * Menampilkan jadwal guru yang sudah melewati
     * batas absensi tetapi belum memiliki catatan absensi.
     *
     * Sistem tidak otomatis menetapkan Alfa.
     */
    public function monitoring(Request $request): View
    {
        abort_unless(
            $request->user()->isAdmin(),
            403,
            'Halaman ini hanya dapat diakses admin.'
        );

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        $semester = Semester::where('is_active', true)->first();

        // Jika tidak ada semester aktif, tampilkan daftar kosong.
        if (!$semester) {
            return view('absensi.admin-monitoring', [
                'schedules' => collect(),
                'today' => $today,
                'now' => $now,
                'totalBelumAbsen' => 0,
                'totalMenungguKonfirmasi' => 0,
            ]);
        }

        $schedules = TeachingSchedule::with([
            'teacher',
            'subject',
            'schoolClass',
        ])
            ->where('semester_id', $semester->id)
            ->where('day_of_week', $today->dayOfWeekIso)
            ->whereHas('teacher')

            // Hanya jadwal yang belum memiliki catatan absensi.
            ->whereDoesntHave('teacherAttendances', function ($query) use ($today) {
                $query->whereDate('date', $today);
            })

            ->orderBy('start_time')
            ->get()
            ->map(function ($schedule) use ($today, $now) {
                $teachingStart = $this->teachingStart(
                    $today,
                    $schedule
                );

                $attendanceOpensAt = $this->attendanceOpensAt(
                    $teachingStart
                );

                $attendanceDeadline = $this->attendanceDeadline(
                    $teachingStart
                );

                $schedule->attendance_opens_at = $attendanceOpensAt;
                $schedule->teaching_start = $teachingStart;
                $schedule->attendance_deadline = $attendanceDeadline;

                if ($now->lt($attendanceOpensAt)) {
                    $schedule->monitoring_status = 'belum_waktunya';
                } elseif ($now->lt($attendanceDeadline)) {
                    $schedule->monitoring_status = 'belum_absen';
                } else {
                    $schedule->monitoring_status = 'perlu_konfirmasi';
                }

                return $schedule;
            });

        // Hanya tampilkan jadwal yang sudah melewati batas absensi.
        $schedules = $schedules
            ->filter(function ($schedule) {
                return $schedule->monitoring_status === 'perlu_konfirmasi';
            })
            ->values();

        return view('absensi.admin-monitoring', [
            'schedules' => $schedules,
            'today' => $today,
            'now' => $now,
            'totalBelumAbsen' => $schedules->count(),
            'totalMenungguKonfirmasi' => $schedules->count(),
        ]);
    }

    /**
     * Admin menetapkan status absensi guru secara manual.
     *
     * Pilihan:
     * - hadir
     * - izin
     * - sakit
     * - alfa
     */
    public function updateMonitoringStatus(
        Request $request,
        TeachingSchedule $schedule
    ): RedirectResponse {
        abort_unless(
            $request->user()->isAdmin(),
            403,
            'Hanya admin yang dapat menetapkan status absensi.'
        );

        $data = $request->validate([
            'status' => [
                'required',
                'in:hadir,izin,sakit,alfa',
            ],
            'admin_note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        // Pastikan jadwal memang untuk hari ini.
        if ((int) $schedule->day_of_week !== $today->dayOfWeekIso) {
            return back()->with(
                'error',
                'Jadwal tersebut bukan jadwal mengajar hari ini.'
            );
        }

        // Pastikan jadwal berasal dari semester aktif.
        $activeSemester = Semester::where('is_active', true)->first();

        if (
            !$activeSemester ||
            (int) $schedule->semester_id !== (int) $activeSemester->id
        ) {
            return back()->with(
                'error',
                'Jadwal tidak termasuk semester aktif.'
            );
        }

        $teachingStart = $this->teachingStart(
            $today,
            $schedule
        );

        $attendanceDeadline = $this->attendanceDeadline(
            $teachingStart
        );

        // Admin baru boleh menetapkan status setelah batas absensi.
        if ($now->lt($attendanceDeadline)) {
            return back()->with(
                'error',
                'Status baru dapat ditetapkan setelah batas absensi berakhir pada pukul ' .
                $attendanceDeadline->copy()->subSecond()->format('H:i:s') .
                '.'
            );
        }

        try {
            DB::transaction(function () use (
                $schedule,
                $today,
                $data,
                $request
            ) {
                $attendance = TeacherAttendance::where(
                    'teacher_id',
                    $schedule->teacher_id
                )
                    ->where(
                        'teaching_schedule_id',
                        $schedule->id
                    )
                    ->whereDate('date', $today)
                    ->lockForUpdate()
                    ->first();

                // Jangan menimpa absensi asli yang dilakukan guru.
                if ($attendance && !$attendance->is_manual) {
                    throw new \RuntimeException(
                        'Guru sudah melakukan absensi asli. Status tidak dapat ditimpa melalui monitoring.'
                    );
                }

                $attributes = [
                    'teacher_id' => $schedule->teacher_id,
                    'teaching_schedule_id' => $schedule->id,
                    'date' => $today->toDateString(),
                ];

                $values = [
                    // Tidak membuat data GPS atau foto palsu.
                    'checked_in_at' => null,
                    'latitude' => null,
                    'longitude' => null,
                    'gps_accuracy_m' => null,
                    'distance_m' => null,
                    'photo_path' => null,

                    'status' => $data['status'],
                    'late_minutes' => 0,
                    'is_demo' => false,

                    // Penanda pencatatan manual.
                    'is_manual' => true,
                    'recorded_by' => $request->user()->id,
                    'admin_note' => $data['admin_note'] ?? null,
                ];

                if ($attendance) {
                    $attendance->update($values);
                } else {
                    $attendance = TeacherAttendance::create(
                        array_merge($attributes, $values)
                    );
                }

                ActivityLogger::log(
                    'ubah_status_absensi',
                    'absensi-guru',
                    'Admin menetapkan status absensi guru menjadi ' .
                    $data['status'],
                    $attendance
                );
            });
        } catch (\RuntimeException $e) {
            return back()->with(
                'error',
                $e->getMessage()
            );
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);

            return back()->with(
                'error',
                'Gagal menyimpan status absensi. Periksa kembali database.'
            );
        }

        return redirect()
            ->route('absensi-guru.monitoring')
            ->with(
                'success',
                'Status absensi guru berhasil ditetapkan.'
            );
    }


    /**
     * Riwayat absensi guru.
     */
    public function riwayat(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user->isAdmin() || $user->canTeach(),
            403
        );

        $q = TeacherAttendance::with([
            'teacher',
            'schedule.subject',
            'schedule.schoolClass',
        ])
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at');

        if (!$user->isAdmin()) {
            $q->where(
                'teacher_id',
                $user->teacher->id
            );
        } elseif ($request->filled('teacher_id')) {
            $q->where(
                'teacher_id',
                $request->integer('teacher_id')
            );
        }

        if ($request->filled('from')) {
            $q->whereDate(
                'date',
                '>=',
                $request->date('from')
            );
        }

        if ($request->filled('to')) {
            $q->whereDate(
                'date',
                '<=',
                $request->date('to')
            );
        }

        if (
            $request->filled('status') &&
            in_array(
                $request->status,
                ['hadir', 'terlambat', 'izin', 'sakit', 'alfa'],
                true
            )
        ) {
            $q->where(
                'status',
                $request->status
            );
        }

        return view('absensi.guru-riwayat', [
            'items' => $q->paginate(20)->withQueryString(),

            'teachers' => $user->isAdmin()
                ? Teacher::where('is_bk', false)
                    ->orderBy('name')
                    ->pluck('name', 'id')
                : collect(),
        ]);
    }

    /**
     * Foto absensi hanya dapat dibuka pemilik atau admin.
     */
    public function foto(
        Request $request,
        TeacherAttendance $attendance
    ): StreamedResponse {
        $user = $request->user();

        abort_unless(
            $user->isAdmin() ||
            $user->teacher?->id === $attendance->teacher_id,
            403
        );

        abort_unless(
            Storage::disk('local')->exists(
                $attendance->photo_path
            ),
            404
        );

        return Storage::disk('local')->response(
            $attendance->photo_path,
            null,
            [
                'Cache-Control' => 'private, max-age=300',
            ]
        );
    }

}

