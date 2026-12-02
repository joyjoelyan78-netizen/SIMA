<?php

namespace App\Services;

use App\Models\ClassMembership;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

/**
 * Mengambil nilai mentah kriteria SPK dari database untuk satu semester.
 * Mengembalikan null (BUKAN 0) bila data memang tidak ada, sehingga kandidat
 * ditandai "tidak lengkap" oleh SawCalculator.
 */
class SpkDataService
{
    private array $cache = [];

    /** @return array<int,array{id:int,label:string}> */
    public function candidates(string $schemeCode, Semester $semester): array
    {
        if ($schemeCode === 'best_teacher') {
            return Teacher::query()->where('is_bk', false)
                ->whereHas('schedules', fn ($q) => $q->where('semester_id', $semester->id))
                ->orderBy('name')->get(['id', 'name', 'nip'])
                ->map(fn ($t) => ['id' => $t->id, 'label' => $t->name.' ('.$t->nip.')'])->all();
        }

        $ids = ClassMembership::where('academic_year_id', $semester->academic_year_id)->pluck('student_id');

        return Student::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'nis'])
            ->map(fn ($s) => ['id' => $s->id, 'label' => $s->name.' ('.$s->nis.')'])->all();
    }

    /** @return array<string,array{value:?float,note:string}> [kode kriteria => ...] */
    public function values(string $schemeCode, int $subjectId, Semester $semester): array
    {
        return match ($schemeCode) {
            'best_student' => $this->bestStudent($subjectId, $semester),
            'best_teacher' => $this->bestTeacher($subjectId, $semester),
            'counseling' => $this->counseling($subjectId, $semester),
            default => throw new \InvalidArgumentException("Skema SPK {$schemeCode} tidak dikenal."),
        };
    }

    // ---------------------------------------------------------------- siswa

    private function studentData(Semester $s): array
    {
        return $this->cache["student{$s->id}"] ??= $this->buildStudentData($s);
    }

    private function buildStudentData(Semester $s): array
    {
        $range = [$s->start_date->toDateString(), $s->end_date->toDateString()];

        $att = [];
        $rows = DB::table('student_attendances')->whereBetween('date', $range)
            ->selectRaw("student_id, status, SUM(is_late) as late, COUNT(*) as total")
            ->groupBy('student_id', 'status')->get();
        foreach ($rows as $r) {
            $att[$r->student_id][$r->status] = ['total' => (int) $r->total, 'late' => (int) $r->late];
        }

        $viol = DB::table('student_violations')->whereNull('deleted_at')->where('semester_id', $s->id)
            ->selectRaw('student_id, SUM(points) as pts')->groupBy('student_id')->pluck('pts', 'student_id')->all();
        $ach = DB::table('achievements')->whereNull('deleted_at')->where('semester_id', $s->id)
            ->selectRaw('student_id, SUM(points) as pts')->groupBy('student_id')->pluck('pts', 'student_id')->all();
        $beh = DB::table('behavior_scores')->where('semester_id', $s->id)->pluck('score', 'student_id')->all();

        $grades = Grade::query()
            ->whereHas('component', fn ($q) => $q->where('semester_id', $s->id))
            ->with('component:id,subject_id,type,date,class_id')
            ->get();
        $finals = GradeCalculator::finalsFromGrades($grades);

        // tren nilai: bandingkan rata-rata paruh awal vs paruh akhir (urut tanggal komponen)
        $trend = [];
        $byStudent = $grades->groupBy('student_id');
        foreach ($byStudent as $sid => $gs) {
            $sorted = $gs->sortBy(fn ($g) => ($g->component->date?->format('Y-m-d') ?? '0000').'-'.$g->component->id)->values();
            if ($sorted->count() >= 4) {
                $half = intdiv($sorted->count(), 2);
                $first = $sorted->take($half)->avg('score');
                $last = $sorted->slice($sorted->count() - $half)->avg('score');
                $trend[$sid] = (float) $last - (float) $first;
            }
        }

        // tugas: komponen tugas pada kelas siswa, mana yang belum ada nilainya
        $classOf = ClassMembership::where('academic_year_id', $s->academic_year_id)->pluck('class_id', 'student_id')->all();
        $tasksByClass = DB::table('grade_components')->where('semester_id', $s->id)->where('type', 'tugas')
            ->select('id', 'class_id')->get()->groupBy('class_id')->map(fn ($c) => $c->pluck('id')->all())->all();
        $graded = DB::table('grades')->whereIn('grade_component_id', collect($tasksByClass)->flatten())
            ->select('student_id', 'grade_component_id')->get()->groupBy('student_id')
            ->map(fn ($c) => $c->pluck('grade_component_id')->all())->all();

        return compact('att', 'viol', 'ach', 'beh', 'finals', 'trend', 'classOf', 'tasksByClass', 'graded');
    }

    private function attendanceStats(array $att): ?array
    {
        $total = array_sum(array_column($att, 'total'));
        if ($total === 0) {
            return null;
        }
        $hadir = $att['hadir']['total'] ?? 0;

        return [
            'total' => $total, 'hadir' => $hadir, 'late' => $att['hadir']['late'] ?? 0,
            'sakit' => $att['sakit']['total'] ?? 0, 'izin' => $att['izin']['total'] ?? 0, 'alfa' => $att['alfa']['total'] ?? 0,
        ];
    }

    private function bestStudent(int $sid, Semester $sem): array
    {
        $d = $this->studentData($sem);
        $st = $this->attendanceStats($d['att'][$sid] ?? []);

        $finals = array_filter(array_column($d['finals'][$sid] ?? [], 'final'), fn ($v) => $v !== null);
        $avg = $finals ? array_sum($finals) / count($finals) : null;

        $points = (float) ($d['viol'][$sid] ?? 0);
        $ach = (float) ($d['ach'][$sid] ?? 0);

        return [
            'academic' => ['value' => $avg !== null ? round($avg, 2) : null, 'note' => $avg !== null ? 'Rata-rata nilai akhir '.count($finals).' mapel' : 'Belum ada nilai'],
            'attendance' => ['value' => $st ? round($st['hadir'] / $st['total'] * 100, 2) : null, 'note' => $st ? "Hadir {$st['hadir']} dari {$st['total']} pertemuan" : 'Belum ada data absensi'],
            'discipline' => ['value' => max(0.0, 100.0 - $points), 'note' => "100 − total poin pelanggaran ({$points}), minimum 0"],
            'achievement' => ['value' => min(100.0, $ach), 'note' => "Total poin prestasi {$ach}, maksimum 100 (tanpa catatan prestasi = 0 yang valid)"],
            'behavior' => ['value' => isset($d['beh'][$sid]) ? (float) $d['beh'][$sid] : null, 'note' => isset($d['beh'][$sid]) ? 'Penilaian perilaku wali kelas' : 'Belum ada penilaian perilaku'],
        ];
    }

    private function counseling(int $sid, Semester $sem): array
    {
        $d = $this->studentData($sem);
        $st = $this->attendanceStats($d['att'][$sid] ?? []);

        $absence = null;
        $absNote = 'Belum ada data absensi';
        $late = null;
        $lateNote = 'Belum ada data kehadiran';
        if ($st) {
            $weighted = $st['alfa'] + 0.5 * ($st['sakit'] + $st['izin']);
            $absence = min(100.0, round($weighted / $st['total'] * 100 * 4, 2));
            $absNote = "(alfa + 0,5×(sakit+izin)) / total × 100 × 4, maks 100 → alfa {$st['alfa']}, sakit {$st['sakit']}, izin {$st['izin']} dari {$st['total']}";
            if ($st['hadir'] > 0) {
                $late = min(100.0, round($st['late'] / $st['hadir'] * 100 * 4, 2));
                $lateNote = "terlambat / hadir × 100 × 4, maks 100 → {$st['late']} dari {$st['hadir']}";
            }
        }

        $viol = min(100.0, (float) ($d['viol'][$sid] ?? 0));

        $decline = null;
        $decNote = 'Nilai belum cukup (min. 4 nilai) untuk melihat tren';
        if (isset($d['trend'][$sid])) {
            $drop = -$d['trend'][$sid];
            $decline = max(0.0, min(100.0, round($drop * 10, 2)));
            $decNote = 'Penurunan rata-rata paruh akhir vs paruh awal semester × 10, rentang 0–100 (selisih '.round($drop, 2).' poin)';
        }

        $tasks = null;
        $taskNote = 'Belum ada tugas pada kelas ini';
        $classId = $d['classOf'][$sid] ?? null;
        $taskIds = $classId ? ($d['tasksByClass'][$classId] ?? []) : [];
        if ($taskIds) {
            $done = count(array_intersect($taskIds, $d['graded'][$sid] ?? []));
            $tasks = round((count($taskIds) - $done) / count($taskIds) * 100, 2);
            $taskNote = (count($taskIds) - $done).' dari '.count($taskIds).' tugas belum bernilai/dikumpulkan';
        }

        return [
            'absence' => ['value' => $absence, 'note' => $absNote],
            'lateness' => ['value' => $late, 'note' => $lateNote],
            'violation' => ['value' => $viol, 'note' => 'Total poin pelanggaran semester, maks 100'],
            'academic_decline' => ['value' => $decline, 'note' => $decNote],
            'tasks_missing' => ['value' => $tasks, 'note' => $taskNote],
        ];
    }

    // ----------------------------------------------------------------- guru

    private function teacherData(Semester $s): array
    {
        return $this->cache["teacher{$s->id}"] ??= $this->buildTeacherData($s);
    }

    private function buildTeacherData(Semester $s): array
    {
        $range = [$s->start_date->toDateString(), $s->end_date->toDateString()];

        $att = [];
        foreach (DB::table('teacher_attendances')->whereBetween('date', $range)
            ->selectRaw('teacher_id, status, COUNT(*) as total')->groupBy('teacher_id', 'status')->get() as $r) {
            $att[$r->teacher_id][$r->status] = (int) $r->total;
        }

        $done = DB::table('teaching_confirmations')->whereBetween('date', $range)->whereNotNull('started_at')->whereNotNull('finished_at')
            ->selectRaw('teacher_id, COUNT(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id')->all();

        $eval = DB::table('teacher_evaluations')->where('semester_id', $s->id)->get()->keyBy('teacher_id');

        return compact('att', 'done', 'eval');
    }

    private function bestTeacher(int $tid, Semester $sem): array
    {
        $d = $this->teacherData($sem);
        $a = $d['att'][$tid] ?? [];
        $total = array_sum($a);
        $present = ($a['hadir'] ?? 0) + ($a['terlambat'] ?? 0);
        $e = $d['eval'][$tid] ?? null;

        return [
            'attendance' => ['value' => $total ? round($present / $total * 100, 2) : null, 'note' => $total ? "Hadir/terlambat {$present} dari {$total} catatan absensi" : 'Belum ada absensi guru'],
            'punctuality' => ['value' => $present ? round(($a['hadir'] ?? 0) / $present * 100, 2) : null, 'note' => $present ? ($a['hadir'] ?? 0)." tepat waktu dari {$present} kehadiran" : 'Belum ada kehadiran'],
            'completion' => ['value' => $present ? min(100.0, round(($d['done'][$tid] ?? 0) / $present * 100, 2)) : null, 'note' => $present ? ($d['done'][$tid] ?? 0)." sesi dikonfirmasi mulai & selesai dari {$present} kehadiran" : 'Belum ada kehadiran'],
            'admin' => ['value' => $e ? (float) $e->admin_completeness : null, 'note' => $e ? 'Evaluasi kelengkapan administrasi' : 'Belum ada evaluasi'],
            'performance' => ['value' => $e ? (float) $e->performance_score : null, 'note' => $e ? 'Evaluasi penilaian kinerja' : 'Belum ada evaluasi'],
        ];
    }
}
