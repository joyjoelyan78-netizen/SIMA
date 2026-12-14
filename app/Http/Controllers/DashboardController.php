<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassMembership;
use App\Models\CounselingRecord;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\SpkPeriod;
use App\Models\SpkResult;
use App\Models\SpkRun;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingConfirmation;
use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\GradeCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin() => $this->admin(),
            $user->hasRole(User::ROLE_WALI) => $this->wali($user),
            $user->hasRole(User::ROLE_GURU) => $this->guru($user),
            $user->isBk() => $this->bk($user),
            default => $this->siswa($user),
        };
    }

    private function pct(?int $part, ?int $total): ?float
    {
        return $total ? round($part / $total * 100, 1) : null;
    }

    private function attendanceNow(): Carbon
    {
        $testNow = env('SIMA_ATTENDANCE_TEST_NOW');

        if (!empty($testNow)) {
            return Carbon::parse($testNow);
        }

        return Carbon::now();
    }

    private function admin(): View
    {
        $now = $this->attendanceNow();
        $today = $now->copy()->startOfDay();

        $sem = Semester::where('is_active', true)->first();
        $ay = AcademicYear::active();

        /*
        |--------------------------------------------------------------------------
        | Monitoring absensi guru
        |--------------------------------------------------------------------------
        | Guru baru masuk daftar konfirmasi setelah melewati batas absensi.
        | Contoh:
        | Jam mengajar 07:00
        | Batas absensi 07:31:00
        |
        | Jika belum ada absensi sampai batas tersebut,
        | jadwal akan dihitung sebagai perlu konfirmasi admin.
        */

        $pendingTeacherAttendance = 0;

        if ($sem) {
            $pendingSchedules = TeachingSchedule::query()
                ->where('semester_id', $sem->id)
                ->where('day_of_week', $today->dayOfWeekIso)
                ->whereNotNull('teacher_id')
                ->whereDoesntHave('teacherAttendances', function ($query) use ($today) {
                    $query->whereDate('date', $today->toDateString());
                })
                ->get(['id', 'start_time']);

            $pendingTeacherAttendance = $pendingSchedules
                ->filter(function ($schedule) use ($today, $now) {
                    $teachingStart = $today->copy()->setTimeFromTimeString(
                        (string) $schedule->start_time
                    );

                    // Batas akhir: 31 menit setelah jam mulai.
                    $deadline = $teachingStart->copy()->addMinutes(31);

                    return $now->greaterThanOrEqualTo($deadline);
                })
                ->count();
        }

        $t = TeacherAttendance::whereDate('date', $today)->selectRaw("COUNT(*) as total, SUM(CASE WHEN status IN ('hadir','terlambat') THEN 1 ELSE 0 END) as present")->first();
        $s = DB::table('student_attendances')->whereDate('date', $today)->selectRaw("COUNT(*) as total, SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) as present")->first();

        $days = collect(range(6, 0))->map(fn ($i) => $today->copy()->subDays($i));
        $sRows = DB::table('student_attendances')->whereBetween('date', [$days->first()->toDateString(), $today->toDateString()])
            ->selectRaw("date, COUNT(*) as total, SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) as present")->groupBy('date')->get()->keyBy(fn ($r) => Carbon::parse($r->date)->toDateString());
        $tRows = DB::table('teacher_attendances')->whereBetween('date', [$days->first()->toDateString(), $today->toDateString()])
            ->selectRaw("date, COUNT(*) as total, SUM(CASE WHEN status IN ('hadir','terlambat') THEN 1 ELSE 0 END) as present")->groupBy('date')->get()->keyBy(fn ($r) => Carbon::parse($r->date)->toDateString());
        $chart = [
            'labels' => $days->map(fn ($d) => $d->format('d/m'))->values(),
            'siswa' => $days->map(fn ($d) => isset($sRows[$d->toDateString()]) ? $this->pct((int) $sRows[$d->toDateString()]->present, (int) $sRows[$d->toDateString()]->total) : null)->values(),
            'guru' => $days->map(fn ($d) => isset($tRows[$d->toDateString()]) ? $this->pct((int) $tRows[$d->toDateString()]->present, (int) $tRows[$d->toDateString()]->total) : null)->values(),
        ];

        $gradeRows = Grade::query()->whereHas('component', fn ($q) => $q->where('semester_id', $sem?->id))->with('component:id,class_id')->get()
            ->groupBy('component.class_id')->map(fn ($g) => round($g->avg('score'), 1));
        $classNames = SchoolClass::whereIn('id', $gradeRows->keys())->pluck('name', 'id');

        return view('admin.dashboard', [
            'totalStudents' => Student::count(), 'totalTeachers' => Teacher::where('is_bk', false)->count(), 'totalClasses' => SchoolClass::count(),
            'teacherToday' => $t, 'studentToday' => $s, 'teacherPct' => $this->pct((int) $t->present, (int) $t->total), 'studentPct' => $this->pct((int) $s->present, (int) $s->total),
            'pendingTeacherAttendance' => $pendingTeacherAttendance,
            'chart' => $chart, 'gradeAvg' => $gradeRows->mapWithKeys(fn ($v, $k) => [$classNames[$k] ?? $k => $v]),
            'violationCount' => StudentViolation::where('semester_id', $sem?->id)->count(), 'violationStudents' => StudentViolation::where('semester_id', $sem?->id)->distinct('student_id')->count('student_id'),
            'logs' => ActivityLog::with('user')->latest('created_at')->limit(8)->get(),
            'periods' => SpkPeriod::with('scheme')->latest('id')->limit(6)->get(),
            'sem' => $sem, 'ay' => $ay,
        ]);
    }

    private function guruData(User $user): array
    {
        $today = Carbon::today();
        $sem = Semester::where('is_active', true)->first();
        $tid = $user->teacher->id;
        $schedules = TeachingSchedule::with(['subject', 'schoolClass'])->where('teacher_id', $tid)->where('semester_id', $sem?->id)->get();
        $todays = $schedules->where('day_of_week', $today->dayOfWeekIso)->sortBy('start_time')->values();
        $att = TeacherAttendance::where('teacher_id', $tid)->whereDate('date', $today)->get()->keyBy('teaching_schedule_id');
        $conf = TeachingConfirmation::where('teacher_id', $tid)->whereDate('date', $today)->get()->keyBy('teaching_schedule_id');
        $filled = DB::table('student_attendances')->whereIn('teaching_schedule_id', $todays->pluck('id'))->whereDate('date', $today)->pluck('teaching_schedule_id')->unique()->all();

        $avg = Grade::whereHas('component', fn ($q) => $q->where('teacher_id', $tid)->where('semester_id', $sem?->id))->with('component:id,class_id,subject_id')->get()
            ->groupBy(fn ($g) => $g->component->class_id.'-'.$g->component->subject_id)->map(fn ($g) => round($g->avg('score'), 1));
        $combos = $schedules->unique(fn ($s) => $s->class_id.'-'.$s->subject_id)->values();

        return compact('todays', 'att', 'conf', 'filled', 'avg', 'combos', 'today');
    }

    private function guru(User $user): View
    {
        return view('guru.dashboard', $this->guruData($user));
    }

    private function wali(User $user): View
    {
        $data = $this->guruData($user);
        $ay = AcademicYear::active();
        $sem = Semester::where('is_active', true)->first();
        $classIds = $user->homeroomClassIds();
        $classes = SchoolClass::whereIn('id', $classIds)->get();
        $studentIds = ClassMembership::whereIn('class_id', $classIds)->where('academic_year_id', $ay?->id)->pluck('student_id');

        $att = DB::table('student_attendances')->whereIn('student_id', $studentIds)->whereBetween('date', [$sem?->start_date->toDateString() ?? '2000-01-01', $sem?->end_date->toDateString() ?? '2100-01-01'])
            ->selectRaw("student_id, COUNT(*) as total, SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN status='alfa' THEN 1 ELSE 0 END) as alfa")->groupBy('student_id')->get();
        $names = Student::whereIn('id', $studentIds)->pluck('name', 'id');
        $problem = $att->map(fn ($r) => (object) ['name' => $names[$r->student_id], 'id' => $r->student_id, 'pct' => $this->pct((int) $r->hadir, (int) $r->total), 'alfa' => $r->alfa])
            ->filter(fn ($r) => $r->pct !== null && $r->pct < 85)->sortBy('pct')->take(8)->values();

        $grades = Grade::whereIn('student_id', $studentIds)->whereHas('component', fn ($q) => $q->where('semester_id', $sem?->id))->with('component:id,subject_id,type')->get();
        $finals = GradeCalculator::finalsFromGrades($grades);
        $avgs = collect($finals)->map(fn ($subs) => collect($subs)->pluck('final')->filter()->avg())->filter();

        return view('wali-kelas.dashboard', $data + [
            'classes' => $classes, 'studentCount' => $studentIds->count(),
            'attPct' => $this->pct((int) $att->sum('hadir'), (int) $att->sum('total')), 'problem' => $problem,
            'classAvg' => $avgs->count() ? round($avgs->avg(), 1) : null,
            'top' => $avgs->sortDesc()->take(5)->map(fn ($v, $id) => (object) ['name' => $names[$id] ?? $id, 'avg' => round($v, 1)])->values(),
            'sem' => $sem,
        ]);
    }

    private function siswa(User $user): View
    {
        $student = $user->student;
        abort_unless($student, 404, 'Data siswa tidak ditemukan untuk akun ini.');
        $sem = Semester::where('is_active', true)->first();
        $class = $student->currentClass();
        $today = Carbon::today();

        $schedule = $class ? TeachingSchedule::with(['subject', 'teacher'])->where('class_id', $class->id)->where('semester_id', $sem?->id)
            ->where('day_of_week', $today->dayOfWeekIso)->orderBy('start_time')->get() : collect();
        $att = $student->attendances()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $total = $att->sum();

        $grades = $student->grades()->whereHas('component', fn ($q) => $q->where('semester_id', $sem?->id))->with('component:id,subject_id,type')->get();
        $finals = collect(GradeCalculator::finalsFromGrades($grades)[$student->id] ?? [])->pluck('final')->filter();

        return view('siswa.dashboard', [
            'student' => $student, 'class' => $class, 'schedule' => $schedule, 'att' => $att, 'attPct' => $this->pct((int) ($att['hadir'] ?? 0), (int) $total),
            'gradeAvg' => $finals->count() ? round($finals->avg(), 1) : null,
            'achievements' => $student->achievements()->count(), 'violationPoints' => $student->violations()->sum('points'),
            'recentAch' => $student->achievements()->with('type')->latest('date')->limit(3)->get(), 'today' => $today,
        ]);
    }

    private function bk(User $user): View
    {
        $sem = Semester::where('is_active', true)->first();
        $status = CounselingRecord::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $followUps = CounselingRecord::with('student')->whereIn('status', ['baru', 'proses'])->orderBy('date')->limit(8)->get();

        $run = SpkRun::whereHas('period', fn ($q) => $q->where('semester_id', $sem?->id)->whereHas('scheme', fn ($s) => $s->where('code', 'counseling')))
            ->orderByDesc('calculated_at')->first();
        $risky = collect();
        if ($run) {
            $risky = SpkResult::with('alternative')->where('spk_run_id', $run->id)->where('is_complete', true)->orderBy('rank')->limit(8)->get();
        }

        return view('bk.dashboard', ['status' => $status, 'total' => $status->sum(), 'followUps' => $followUps, 'run' => $run, 'risky' => $risky,
            'recent' => CounselingRecord::with('student')->latest('date')->limit(5)->get()]);
    }
}
