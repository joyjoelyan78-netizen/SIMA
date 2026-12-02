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

class TeacherAttendanceController extends Controller
{
    /** Jadwal hari ini milik guru + status absensi datang & konfirmasi mengajar. */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canTeach(), 403, 'Halaman ini hanya untuk guru.');
        $today = Carbon::today();
        $sem = Semester::where('is_active', true)->first();

        $schedules = TeachingSchedule::with(['subject', 'schoolClass'])
            ->where('teacher_id', $user->teacher->id)->where('semester_id', $sem?->id)
            ->orderBy('day_of_week')->orderBy('start_time')->get();

        $att = TeacherAttendance::where('teacher_id', $user->teacher->id)->whereDate('date', $today)->get()->keyBy('teaching_schedule_id');
        $conf = TeachingConfirmation::where('teacher_id', $user->teacher->id)->whereDate('date', $today)->get()->keyBy('teaching_schedule_id');

        return view('absensi.guru-index', [
            'schedules' => $schedules, 'todayDow' => $today->dayOfWeekIso, 'att' => $att, 'conf' => $conf, 'today' => $today,
            'settings' => SchoolSetting::current(),
        ]);
    }

    public function create(Request $request, TeachingSchedule $schedule): View|RedirectResponse
    {
        $this->authorize('manage', $schedule);
        $today = Carbon::today();
        if ($schedule->day_of_week !== $today->dayOfWeekIso) {
            return redirect()->route('absensi-guru.index')->with('error', 'Absensi hanya dapat dilakukan pada hari jadwal tersebut.');
        }
        if (TeacherAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $today)->exists()) {
            return redirect()->route('absensi-guru.index')->with('error', 'Anda sudah melakukan absensi untuk jadwal ini.');
        }
        $schedule->load(['subject', 'schoolClass']);

        return view('absensi.guru-create', ['schedule' => $schedule, 'settings' => SchoolSetting::current()]);
    }

    public function store(TeacherAttendanceRequest $request, TeachingSchedule $schedule): RedirectResponse
    {
        $this->authorize('manage', $schedule);
        $settings = SchoolSetting::current();
        $today = Carbon::today();

        $data = $request->validated();

        if ($schedule->day_of_week !== $today->dayOfWeekIso) {
            return back()->with('error', 'Absensi hanya dapat dilakukan pada hari jadwal tersebut.');
        }
        if ($settings->latitude === null || $settings->longitude === null) {
            return back()->with('error', 'Koordinat sekolah belum diatur oleh admin.');
        }
        if ((float) $data['accuracy'] > $settings->max_gps_accuracy_m) {
            return back()->with('error', "Akurasi GPS terlalu buruk ({$data['accuracy']} m, maksimal {$settings->max_gps_accuracy_m} m). Pindah ke tempat terbuka lalu coba lagi.");
        }

        $distance = GeoService::haversine((float) $data['latitude'], (float) $data['longitude'], (float) $settings->latitude, (float) $settings->longitude);
        if ($distance > $settings->attendance_radius_m) {
            return back()->with('error', 'Lokasi Anda di luar radius sekolah ('.round($distance).' m dari sekolah, maksimal '.$settings->attendance_radius_m.' m). Absensi ditolak.');
        }

        $binary = base64_decode(substr($data['photo'], strlen('data:image/jpeg;base64,')), true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024 || @getimagesizefromstring($binary) === false || (getimagesizefromstring($binary)['mime'] ?? '') !== 'image/jpeg') {
            return back()->with('error', 'Foto tidak valid (harus JPEG, maksimal 2 MB).');
        }

        $now = now();
        $start = Carbon::parse($today->toDateString().' '.$schedule->start_time);
        $lateMinutes = max(0, (int) $start->diffInMinutes($now, false));
        $late = $lateMinutes > $settings->late_tolerance_min;

        try {
            $path = 'teacher-attendance/'.$today->format('Y/m').'/'.$schedule->teacher_id.'-'.$schedule->id.'-'.$today->format('Ymd').'-'.bin2hex(random_bytes(4)).'.jpg';
            DB::transaction(function () use ($schedule, $today, $now, $data, $distance, $path, $binary, $late, $lateMinutes) {
                $att = TeacherAttendance::create([
                    'teacher_id' => $schedule->teacher_id, 'teaching_schedule_id' => $schedule->id, 'date' => $today->toDateString(),
                    'checked_in_at' => $now, 'latitude' => $data['latitude'], 'longitude' => $data['longitude'],
                    'gps_accuracy_m' => $data['accuracy'], 'distance_m' => round($distance, 2), 'photo_path' => $path,
                    'status' => $late ? 'terlambat' : 'hadir', 'late_minutes' => $late ? $lateMinutes : 0, 'is_demo' => false,
                ]);
                Storage::disk('local')->put($path, $binary);
                ActivityLogger::log('absen_guru', 'absensi-guru', 'Absensi datang guru ('.($late ? 'terlambat' : 'tepat waktu').')', $att);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('absensi-guru.index')->with('error', 'Absensi untuk jadwal ini sudah tercatat.');
        }

        return redirect()->route('absensi-guru.index')->with('success', 'Absensi berhasil. Jarak ke sekolah '.round($distance).' m'.($late ? ", terlambat {$lateMinutes} menit." : '.'));
    }

    /** Konfirmasi mulai masuk kelas (terpisah dari absensi datang). */
    public function mulai(Request $request, TeachingSchedule $schedule): RedirectResponse
    {
        $this->authorize('manage', $schedule);
        $today = Carbon::today();
        if (! TeacherAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $today)->whereIn('status', ['hadir', 'terlambat'])->exists()) {
            return back()->with('error', 'Lakukan absensi datang terlebih dahulu.');
        }
        $c = TeachingConfirmation::firstOrCreate(
            ['teaching_schedule_id' => $schedule->id, 'date' => $today->toDateString()],
            ['teacher_id' => $schedule->teacher_id, 'started_at' => now()]
        );
        if (! $c->wasRecentlyCreated) {
            return back()->with('error', 'Konfirmasi mulai mengajar sudah tercatat.');
        }
        ActivityLogger::log('mulai_mengajar', 'absensi-guru', 'Konfirmasi mulai masuk kelas', $c);

        return back()->with('success', 'Konfirmasi mulai mengajar tercatat.');
    }

    public function selesai(Request $request, TeachingSchedule $schedule): RedirectResponse
    {
        $this->authorize('manage', $schedule);
        $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $c = TeachingConfirmation::where('teaching_schedule_id', $schedule->id)->whereDate('date', Carbon::today())->first();
        if (! $c || ! $c->started_at) {
            return back()->with('error', 'Konfirmasi mulai mengajar belum dilakukan.');
        }
        if ($c->finished_at) {
            return back()->with('error', 'Konfirmasi selesai mengajar sudah tercatat.');
        }
        $c->update(['finished_at' => now(), 'notes' => $request->input('notes')]);
        ActivityLogger::log('selesai_mengajar', 'absensi-guru', 'Konfirmasi selesai mengajar', $c);

        return back()->with('success', 'Konfirmasi selesai mengajar tercatat.');
    }

    /** Riwayat: admin melihat semua, guru hanya miliknya. */
    public function riwayat(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->canTeach(), 403);

        $q = TeacherAttendance::with(['teacher', 'schedule.subject', 'schedule.schoolClass'])->orderByDesc('date')->orderByDesc('checked_in_at');
        if (! $user->isAdmin()) {
            $q->where('teacher_id', $user->teacher->id);
        } elseif ($request->filled('teacher_id')) {
            $q->where('teacher_id', $request->integer('teacher_id'));
        }
        if ($request->filled('from')) {
            $q->whereDate('date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('date', '<=', $request->date('to'));
        }
        if ($request->filled('status') && in_array($request->status, ['hadir', 'terlambat', 'izin', 'sakit', 'alfa'], true)) {
            $q->where('status', $request->status);
        }

        return view('absensi.guru-riwayat', [
            'items' => $q->paginate(20)->withQueryString(),
            'teachers' => $user->isAdmin() ? Teacher::where('is_bk', false)->orderBy('name')->pluck('name', 'id') : collect(),
        ]);
    }

    /** Foto absensi disimpan di disk privat dan hanya dapat dibuka pemilik/admin. */
    public function foto(Request $request, TeacherAttendance $attendance): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->teacher?->id === $attendance->teacher_id, 403);
        abort_unless(Storage::disk('local')->exists($attendance->photo_path), 404);

        return Storage::disk('local')->response($attendance->photo_path, null, ['Cache-Control' => 'private, max-age=300']);
    }
}
