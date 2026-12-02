<?php

namespace App\Services;

use App\Http\Controllers\Concerns\HandlesStudentRecords;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\ClassMembership;
use App\Models\CounselingRecord;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\SpkResult;
use App\Models\SpkRun;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh laporan dihasilkan sebagai tabel generik (judul, header, baris)
 * sehingga tampilan web, cetak, Excel, dan PDF memakai data yang sama.
 */
class ReportService
{
    use HandlesStudentRecords;

    public const TYPES = [
        'siswa' => 'Data Siswa', 'guru' => 'Data Guru', 'kelas' => 'Data Kelas', 'absensi-siswa' => 'Absensi Siswa', 'absensi-guru' => 'Absensi Guru',
        'nilai' => 'Nilai', 'prestasi' => 'Prestasi', 'pelanggaran' => 'Pelanggaran', 'konseling' => 'Konseling', 'spk' => 'Hasil SPK',
    ];

    /** Jenis laporan yang boleh diakses sebuah peran. */
    public static function allowedTypes(User $user): array
    {
        if ($user->isAdmin()) {
            return self::TYPES;
        }
        $keys = match (true) {
            $user->isBk() => ['siswa', 'absensi-siswa', 'prestasi', 'pelanggaran', 'konseling', 'spk'],
            $user->canTeach() => ['siswa', 'absensi-siswa', 'absensi-guru', 'nilai', 'prestasi', 'pelanggaran'],
            default => [],
        };

        return array_intersect_key(self::TYPES, array_flip($keys));
    }

    public function build(string $type, array $f, User $user): array
    {
        abort_unless(isset(self::allowedTypes($user)[$type]), 403, 'Anda tidak berwenang atas laporan ini.');
        $r = match ($type) {
            'siswa' => $this->siswa($f, $user),
            'guru' => $this->guru(),
            'kelas' => $this->kelas(),
            'absensi-siswa' => $this->absensiSiswa($f, $user),
            'absensi-guru' => $this->absensiGuru($f, $user),
            'nilai' => $this->nilai($f, $user),
            'prestasi' => $this->prestasi($f, $user),
            'pelanggaran' => $this->pelanggaran($f, $user),
            'konseling' => $this->konseling($f),
            'spk' => $this->spk($f, $user),
        };
        $r['title'] = 'Laporan '.self::TYPES[$type];

        return $r;
    }

    private function classMap(): array
    {
        $ay = AcademicYear::active();

        return ClassMembership::where('academic_year_id', $ay?->id)->with('schoolClass')->get()->mapWithKeys(fn ($m) => [$m->student_id => $m->schoolClass->name])->all();
    }

    /** ID siswa sesuai hak akses dan filter kelas. */
    private function scopedStudentIds(array $f, User $user): array
    {
        $ay = AcademicYear::active();
        $q = ClassMembership::where('academic_year_id', $f['academic_year_id'] ?? $ay?->id);
        if (! empty($f['class_id'])) {
            $q->where('class_id', $f['class_id']);
        }
        $ids = $q->pluck('student_id')->all();
        $visible = $this->visibleStudentIds($user);

        return $visible === null ? $ids : array_values(array_intersect($ids, $visible));
    }

    private function siswa(array $f, User $user): array
    {
        $classes = $this->classMap();
        $rows = Student::whereIn('id', $this->scopedStudentIds($f, $user))->orderBy('name')->get()
            ->map(fn ($s) => [$s->nis, $s->nisn ?? '-', $s->name, $s->gender, $classes[$s->id] ?? '-', $s->parent_name ?? '-', $s->parent_phone ?? '-'])->all();

        return ['headings' => ['NIS', 'NISN', 'Nama', 'L/P', 'Kelas', 'Orang Tua/Wali', 'No. HP'], 'rows' => $rows];
    }

    private function guru(): array
    {
        $rows = Teacher::with('user.role')->orderBy('name')->get()->map(fn ($t) => [$t->nip, $t->name, $t->gender, $t->phone ?? '-', $t->user->role->label ?? '-', $t->is_bk ? 'Ya' : 'Tidak'])->all();

        return ['headings' => ['NIP', 'Nama', 'L/P', 'No. HP', 'Peran', 'Guru BK'], 'rows' => $rows];
    }

    private function kelas(): array
    {
        $ay = AcademicYear::active();
        $rows = SchoolClass::with('major')->withCount(['memberships as siswa_count' => fn ($q) => $q->where('academic_year_id', $ay?->id)])->orderBy('name')->get()
            ->map(fn ($c) => [$c->name, $c->grade_level, $c->major->name ?? '-', $c->siswa_count])->all();

        return ['headings' => ['Kelas', 'Tingkat', 'Jurusan', 'Jumlah Siswa'], 'rows' => $rows];
    }

    private function absensiSiswa(array $f, User $user): array
    {
        $ids = $this->scopedStudentIds($f, $user);
        $q = DB::table('student_attendances as sa')->join('students as s', 's.id', '=', 'sa.student_id')->join('teaching_schedules as ts', 'ts.id', '=', 'sa.teaching_schedule_id')
            ->whereIn('sa.student_id', $ids)
            ->selectRaw("s.nis, s.name, SUM(CASE WHEN sa.status='hadir' THEN 1 ELSE 0 END) as hadir, SUM(CASE WHEN sa.status='sakit' THEN 1 ELSE 0 END) as sakit, SUM(CASE WHEN sa.status='izin' THEN 1 ELSE 0 END) as izin, SUM(CASE WHEN sa.status='alfa' THEN 1 ELSE 0 END) as alfa, COUNT(*) as total, s.id as sid")
            ->groupBy('s.id', 's.nis', 's.name')->orderBy('s.name');
        if (! empty($f['from'])) $q->whereDate('sa.date', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('sa.date', '<=', $f['to']);
        if (! empty($f['subject_id'])) $q->where('ts.subject_id', $f['subject_id']);
        if (! empty($f['semester_id']) && ($sem = Semester::find($f['semester_id']))) $q->whereBetween('sa.date', [$sem->start_date->toDateString(), $sem->end_date->toDateString()]);
        $classes = $this->classMap();
        $rows = $q->get()->map(fn ($r) => [$r->nis, $r->name, $classes[$r->sid] ?? '-', $r->hadir, $r->sakit, $r->izin, $r->alfa, $r->total, $r->total ? round($r->hadir / $r->total * 100, 1).'%' : '-'])->all();

        return ['headings' => ['NIS', 'Nama', 'Kelas', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Total', '% Hadir'], 'rows' => $rows];
    }

    private function absensiGuru(array $f, User $user): array
    {
        $q = TeacherAttendance::with(['teacher', 'schedule.subject', 'schedule.schoolClass'])->orderBy('date')->orderBy('checked_in_at');
        if (! $user->isAdmin()) {
            $q->where('teacher_id', $user->teacher->id);
        }
        if (! empty($f['from'])) $q->whereDate('date', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('date', '<=', $f['to']);
        if (! empty($f['class_id'])) $q->whereHas('schedule', fn ($s) => $s->where('class_id', $f['class_id']));
        if (! empty($f['subject_id'])) $q->whereHas('schedule', fn ($s) => $s->where('subject_id', $f['subject_id']));
        $rows = $q->limit(5000)->get()->map(fn ($a) => [$a->date->format('d/m/Y'), $a->teacher->name, $a->schedule->schoolClass->name, $a->schedule->subject->name, $a->checked_in_at->format('H:i'),
            ucfirst($a->status), round($a->distance_m).' m', $a->is_demo ? 'DEMO' : ''])->all();

        return ['headings' => ['Tanggal', 'Guru', 'Kelas', 'Mapel', 'Jam Datang', 'Status', 'Jarak', 'Ket.'], 'rows' => $rows];
    }

    private function nilai(array $f, User $user): array
    {
        $sem = ! empty($f['semester_id']) ? Semester::find($f['semester_id']) : Semester::where('is_active', true)->first();
        $ids = $this->scopedStudentIds($f, $user);
        $grades = Grade::whereIn('student_id', $ids)
            ->whereHas('component', fn ($q) => $q->where('semester_id', $sem?->id)->when(! empty($f['subject_id']), fn ($x) => $x->where('subject_id', $f['subject_id'])))
            ->with('component.subject')->get();
        $finals = GradeCalculator::finalsFromGrades($grades);
        $students = Student::whereIn('id', array_keys($finals))->orderBy('name')->get();
        $subjects = $grades->pluck('component.subject')->unique('id')->sortBy('name');
        $classes = $this->classMap();
        $rows = [];
        foreach ($students as $s) {
            $vals = [];
            $row = [$s->nis, $s->name, $classes[$s->id] ?? '-'];
            foreach ($subjects as $sub) {
                $v = $finals[$s->id][$sub->id]['final'] ?? null;
                $row[] = $v ?? '-';
                if ($v !== null) $vals[] = $v;
            }
            $row[] = $vals ? round(array_sum($vals) / count($vals), 2) : '-';
            $rows[] = $row;
        }

        return ['headings' => array_merge(['NIS', 'Nama', 'Kelas'], $subjects->pluck('code')->all(), ['Rata-rata']), 'rows' => $rows];
    }

    private function prestasi(array $f, User $user): array
    {
        $ids = $this->scopedStudentIds($f, $user);
        $q = Achievement::with(['student', 'type'])->whereIn('student_id', $ids)->orderBy('date');
        if (! empty($f['from'])) $q->whereDate('date', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('date', '<=', $f['to']);
        if (! empty($f['semester_id'])) $q->where('semester_id', $f['semester_id']);
        $classes = $this->classMap();
        $rows = $q->get()->map(fn ($a) => [$a->date->format('d/m/Y'), $a->student->nis, $a->student->name, $classes[$a->student_id] ?? '-', $a->title, $a->type->name, ucfirst($a->level), $a->points])->all();

        return ['headings' => ['Tanggal', 'NIS', 'Nama', 'Kelas', 'Prestasi', 'Jenis', 'Tingkat', 'Poin'], 'rows' => $rows];
    }

    private function pelanggaran(array $f, User $user): array
    {
        $ids = $this->scopedStudentIds($f, $user);
        $q = StudentViolation::with(['student', 'type'])->whereIn('student_id', $ids)->orderBy('date');
        if (! empty($f['from'])) $q->whereDate('date', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('date', '<=', $f['to']);
        if (! empty($f['semester_id'])) $q->where('semester_id', $f['semester_id']);
        $classes = $this->classMap();
        $rows = $q->get()->map(fn ($v) => [$v->date->format('d/m/Y'), $v->student->nis, $v->student->name, $classes[$v->student_id] ?? '-', $v->type->name, ucfirst($v->type->category), $v->points])->all();

        return ['headings' => ['Tanggal', 'NIS', 'Nama', 'Kelas', 'Pelanggaran', 'Kategori', 'Poin'], 'rows' => $rows];
    }

    /** Laporan konseling tidak memuat catatan rahasia. */
    private function konseling(array $f): array
    {
        $q = CounselingRecord::with(['student', 'counselor'])->orderBy('date');
        if (! empty($f['from'])) $q->whereDate('date', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('date', '<=', $f['to']);
        if (! empty($f['semester_id'])) $q->where('semester_id', $f['semester_id']);
        $classes = $this->classMap();
        $rows = $q->get()->filter(fn ($c) => empty($f['class_id']) || ($classes[$c->student_id] ?? null) === SchoolClass::find($f['class_id'])?->name)
            ->map(fn ($c) => [$c->date->format('d/m/Y'), $c->student->nis, $c->student->name, $classes[$c->student_id] ?? '-', $c->issue_type, $c->counselor->name, ucfirst($c->status)])->values()->all();

        return ['headings' => ['Tanggal', 'NIS', 'Nama', 'Kelas', 'Jenis Masalah', 'Konselor', 'Status'], 'rows' => $rows];
    }

    private function spk(array $f, User $user): array
    {
        $q = SpkRun::with('period.scheme', 'period.semester')->whereHas('period', function ($p) use ($f, $user) {
            if (! empty($f['semester_id'])) $p->where('semester_id', $f['semester_id']);
            if (! $user->isAdmin()) $p->whereHas('scheme', fn ($s) => $s->where('code', 'counseling'));
        })->orderByDesc('calculated_at');
        $run = ! empty($f['run_id']) ? (clone $q)->find($f['run_id']) : $q->first();
        if (! $run) {
            return ['headings' => ['Info'], 'rows' => [['Belum ada hasil perhitungan SPK untuk filter ini.']]];
        }
        $rows = SpkResult::with('alternative')->where('spk_run_id', $run->id)->where('is_complete', true)->orderBy('rank')->get()
            ->map(fn ($r) => [$r->rank.($r->is_tied ? ' (seri)' : ''), $r->alternative->label, number_format($r->preference, 4), $run->period->scheme->name, 'Run #'.$run->run_number, $run->status])->all();

        return ['headings' => ['Peringkat', 'Kandidat', 'Nilai Preferensi', 'Skema', 'Run', 'Status'], 'rows' => $rows];
    }
}
