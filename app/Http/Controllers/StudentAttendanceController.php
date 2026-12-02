<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentAttendanceChange;
use App\Models\Subject;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentAttendanceController extends Controller
{
    public const STATUSES = ['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alfa' => 'Alfa'];

    /** Batasan data per peran. Mengembalikan null jika tanpa batas (admin & BK). */
    private function scope(User $user): ?array
    {
        if ($user->isAdmin() || $user->isBk()) {
            return null;
        }
        abort_unless($user->canTeach(), 403);

        return ['teacher_id' => $user->teacher->id, 'class_ids' => $user->homeroomClassIds()];
    }

    private function applyScope($query, ?array $scope, string $tsAlias = 'ts')
    {
        if ($scope) {
            $query->where(function ($w) use ($scope, $tsAlias) {
                $w->where("$tsAlias.teacher_id", $scope['teacher_id']);
                if ($scope['class_ids']) {
                    $w->orWhereIn("$tsAlias.class_id", $scope['class_ids']);
                }
            });
        }

        return $query;
    }

    /** Daftar jadwal guru + status pengisian pada tanggal terpilih. */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canTeach(), 403, 'Absensi siswa diinput oleh guru.');
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();
        if ($date->gt(Carbon::today())) {
            $date = Carbon::today();
        }
        $sem = Semester::where('is_active', true)->first();

        $schedules = TeachingSchedule::with(['subject', 'schoolClass'])
            ->where('teacher_id', $user->teacher->id)->where('semester_id', $sem?->id)
            ->where('day_of_week', $date->dayOfWeekIso)->orderBy('start_time')->get();

        $filled = StudentAttendance::whereIn('teaching_schedule_id', $schedules->pluck('id'))->whereDate('date', $date)
            ->select('teaching_schedule_id', DB::raw('count(*) as n'))->groupBy('teaching_schedule_id')->pluck('n', 'teaching_schedule_id');

        return view('absensi.siswa-index', compact('schedules', 'filled', 'date'));
    }

    public function form(Request $request, TeachingSchedule $schedule): View|RedirectResponse
    {
        $this->authorize('takeStudentAttendance', $schedule);
        $date = Carbon::parse($request->query('date', Carbon::today()->toDateString()))->startOfDay();
        if ($date->gt(Carbon::today()) || $date->dayOfWeekIso !== $schedule->day_of_week) {
            return redirect()->route('absensi-siswa.index')->with('error', 'Tanggal tidak valid untuk jadwal ini.');
        }
        $schedule->load(['subject', 'schoolClass', 'semester']);

        $students = Student::whereIn('id', ClassMembership::where('class_id', $schedule->class_id)
            ->where('academic_year_id', $schedule->semester->academic_year_id)->pluck('student_id'))->orderBy('name')->get();
        $existing = StudentAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $date)->get()->keyBy('student_id');

        return view('absensi.siswa-form', [
            'schedule' => $schedule, 'students' => $students, 'existing' => $existing, 'date' => $date, 'statuses' => self::STATUSES,
            'locked' => $this->isLocked($request->user(), $existing->first()),
        ]);
    }

    /** Guru hanya dapat mengubah absensi dalam batas jam yang diatur admin. */
    private function isLocked(User $user, ?StudentAttendance $first): bool
    {
        if (! $first || $user->isAdmin()) {
            return false;
        }
        $hours = SchoolSetting::current()->student_edit_window_hours;

        return $first->recorded_at->copy()->addHours($hours)->isPast();
    }

    public function store(Request $request, TeachingSchedule $schedule): RedirectResponse
    {
        $this->authorize('takeStudentAttendance', $schedule);
        $schedule->load('semester');
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:hadir,sakit,izin,alfa'],
            'late' => ['nullable', 'array'],
            'late.*' => ['boolean'],
            'note' => ['nullable', 'array'],
            'note.*' => ['nullable', 'string', 'max:200'],
        ]);
        $date = Carbon::parse($data['date'])->startOfDay();
        if ($date->dayOfWeekIso !== $schedule->day_of_week) {
            throw ValidationException::withMessages(['date' => 'Tanggal tidak sesuai hari jadwal.']);
        }
        if ($date->lt($schedule->semester->start_date) || $date->gt($schedule->semester->end_date)) {
            throw ValidationException::withMessages(['date' => 'Tanggal di luar rentang semester jadwal.']);
        }

        $memberIds = ClassMembership::where('class_id', $schedule->class_id)->where('academic_year_id', $schedule->semester->academic_year_id)->pluck('student_id')->all();
        $submitted = array_map('intval', array_keys($data['status']));
        // Cegah manipulasi: hanya siswa yang benar-benar anggota kelas yang boleh diabsen
        if (array_diff($submitted, $memberIds) || array_diff($memberIds, $submitted)) {
            throw ValidationException::withMessages(['status' => 'Daftar siswa tidak sesuai dengan anggota kelas.']);
        }

        $existing = StudentAttendance::where('teaching_schedule_id', $schedule->id)->whereDate('date', $date)->get()->keyBy('student_id');
        if ($this->isLocked($request->user(), $existing->first())) {
            return back()->with('error', 'Batas waktu perubahan absensi telah lewat. Hubungi admin untuk koreksi.');
        }

        $changed = 0;
        DB::transaction(function () use ($data, $schedule, $date, $existing, $request, &$changed) {
            $now = now();
            foreach ($data['status'] as $sid => $status) {
                $sid = (int) $sid;
                $late = $status === 'hadir' && ! empty($data['late'][$sid]);
                $note = $data['note'][$sid] ?? null;
                $row = $existing->get($sid);
                if ($row) {
                    if ($row->status !== $status) {
                        StudentAttendanceChange::create([
                            'student_attendance_id' => $row->id, 'old_status' => $row->status, 'new_status' => $status,
                            'changed_by' => $request->user()->id, 'changed_at' => $now,
                        ]);
                        $changed++;
                    }
                    $row->update(['status' => $status, 'is_late' => $late, 'note' => $note]);
                } else {
                    StudentAttendance::create([
                        'teaching_schedule_id' => $schedule->id, 'student_id' => $sid, 'date' => $date->toDateString(),
                        'status' => $status, 'is_late' => $late, 'note' => $note, 'recorded_by' => $request->user()->id, 'recorded_at' => $now,
                    ]);
                }
            }
            ActivityLogger::log($existing->isEmpty() ? 'input_absensi' : 'ubah_absensi', 'absensi-siswa',
                'Absensi siswa '.$schedule->id.' tanggal '.$date->toDateString().($existing->isEmpty() ? '' : " ({$changed} perubahan status)"), $schedule);
        });

        return redirect()->route('absensi-siswa.index', ['date' => $date->toDateString()])->with('success', 'Absensi siswa berhasil disimpan.');
    }

    public function riwayat(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole(User::ROLE_SISWA), 403);
        $scope = $this->scope($user);

        $q = DB::table('student_attendances as sa')
            ->join('teaching_schedules as ts', 'ts.id', '=', 'sa.teaching_schedule_id')
            ->join('students as s', 's.id', '=', 'sa.student_id')
            ->join('classes as c', 'c.id', '=', 'ts.class_id')
            ->join('subjects as sb', 'sb.id', '=', 'ts.subject_id')
            ->join('users as u', 'u.id', '=', 'sa.recorded_by')
            ->select('sa.id', 'sa.date', 'sa.status', 'sa.is_late', 'sa.note', 'sa.recorded_at', 's.name as student', 's.nis', 'c.name as class', 'sb.name as subject', 'u.name as recorder')
            ->orderByDesc('sa.date')->orderBy('c.name')->orderBy('s.name');
        $this->applyScope($q, $scope);
        if ($request->filled('class_id')) $q->where('ts.class_id', $request->integer('class_id'));
        if ($request->filled('subject_id')) $q->where('ts.subject_id', $request->integer('subject_id'));
        if ($request->filled('status') && isset(self::STATUSES[$request->status])) $q->where('sa.status', $request->status);
        if ($request->filled('from')) $q->whereDate('sa.date', '>=', $request->date('from'));
        if ($request->filled('to')) $q->whereDate('sa.date', '<=', $request->date('to'));
        if ($request->filled('q')) $q->where(fn ($w) => $w->where('s.name', 'like', '%'.$request->q.'%')->orWhere('s.nis', 'like', '%'.$request->q.'%'));

        return view('absensi.siswa-riwayat', [
            'items' => $q->paginate(25)->withQueryString(), 'statuses' => self::STATUSES,
            'classes' => SchoolClass::orderBy('name')->pluck('name', 'id'), 'subjects' => Subject::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Rekap harian/mingguan/bulanan/semester per siswa, kelas, atau mata pelajaran. */
    public function rekap(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole(User::ROLE_SISWA), 403);
        $scope = $this->scope($user);

        $period = in_array($request->input('period'), ['harian', 'mingguan', 'bulanan', 'semester'], true) ? $request->input('period') : 'bulanan';
        $group = in_array($request->input('group'), ['siswa', 'kelas', 'mapel'], true) ? $request->input('group') : 'siswa';
        $ref = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();
        $sem = Semester::where('is_active', true)->first();

        [$from, $to] = match ($period) {
            'harian' => [$ref->copy()->startOfDay(), $ref->copy()->endOfDay()],
            'mingguan' => [$ref->copy()->startOfWeek(), $ref->copy()->endOfWeek()],
            'bulanan' => [$ref->copy()->startOfMonth(), $ref->copy()->endOfMonth()],
            'semester' => [$sem?->start_date->copy() ?? $ref->copy()->startOfYear(), $sem?->end_date->copy() ?? $ref->copy()->endOfYear()],
        };

        [$sel, $grp] = match ($group) {
            'siswa' => ['s.nis as code, s.name as label, c.name as extra', ['s.id', 's.nis', 's.name', 'c.name']],
            'kelas' => ["c.name as code, c.name as label, '' as extra", ['c.id', 'c.name']],
            'mapel' => ['sb.code as code, sb.name as label, \'\' as extra', ['sb.id', 'sb.code', 'sb.name']],
        };

        $q = DB::table('student_attendances as sa')
            ->join('teaching_schedules as ts', 'ts.id', '=', 'sa.teaching_schedule_id')
            ->join('students as s', 's.id', '=', 'sa.student_id')
            ->join('classes as c', 'c.id', '=', 'ts.class_id')
            ->join('subjects as sb', 'sb.id', '=', 'ts.subject_id')
            ->whereBetween('sa.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw($sel.", SUM(CASE WHEN sa.status='hadir' THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN sa.status='sakit' THEN 1 ELSE 0 END) as sakit, SUM(CASE WHEN sa.status='izin' THEN 1 ELSE 0 END) as izin, SUM(CASE WHEN sa.status='alfa' THEN 1 ELSE 0 END) as alfa, SUM(sa.is_late) as terlambat, COUNT(*) as total")
            ->groupBy($grp)->orderBy('label');
        $this->applyScope($q, $scope);
        if ($request->filled('class_id')) $q->where('ts.class_id', $request->integer('class_id'));
        if ($request->filled('subject_id')) $q->where('ts.subject_id', $request->integer('subject_id'));
        if ($request->filled('student_id')) $q->where('sa.student_id', $request->integer('student_id'));

        $rows = $q->get()->map(function ($r) {
            $r->persen = $r->total ? round($r->hadir / $r->total * 100, 1) : 0;

            return $r;
        });

        return view('absensi.siswa-rekap', [
            'rows' => $rows, 'period' => $period, 'group' => $group, 'from' => $from, 'to' => $to, 'ref' => $ref,
            'classes' => SchoolClass::orderBy('name')->pluck('name', 'id'), 'subjects' => Subject::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Riwayat perubahan absensi (admin). */
    public function perubahan(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $items = StudentAttendanceChange::with(['attendance.student', 'attendance.schedule.subject', 'attendance.schedule.schoolClass', 'changer'])
            ->orderByDesc('changed_at')->paginate(25);

        return view('absensi.siswa-perubahan', compact('items'));
    }
}
