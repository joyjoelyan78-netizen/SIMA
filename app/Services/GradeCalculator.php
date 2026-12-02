<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeWeight;
use Illuminate\Support\Collection;

class GradeCalculator
{
    public const TYPES = [
        'tugas' => 'Tugas',
        'kuis' => 'Kuis',
        'ulangan_harian' => 'Ulangan Harian',
        'uts' => 'UTS',
        'uas' => 'UAS',
    ];

    /** Bobot (persen) per jenis komponen dari database; default 20 tiap jenis jika belum diatur. */
    public static function weights(): array
    {
        $w = GradeWeight::pluck('weight', 'type')->map(fn ($v) => (float) $v)->all();
        foreach (array_keys(self::TYPES) as $t) {
            $w[$t] ??= 20.0;
        }

        return $w;
    }

    /**
     * Nilai akhir satu mata pelajaran.
     * Rata-rata per jenis dihitung dari nilai yang ada; jenis yang belum punya nilai
     * TIDAK dianggap 0 — bobot dinormalisasi ulang di antara jenis yang tersedia.
     *
     * @param  array<string,array<int,float>>  $scoresByType  ['tugas' => [80, 90], 'uts' => [85]]
     * @param  array<string,float>  $weights  persen per jenis
     * @return array{final:?float, by_type:array<string,float>, complete:bool}
     */
    public static function finalScore(array $scoresByType, array $weights): array
    {
        $byType = [];
        $wSum = 0.0;
        $acc = 0.0;
        foreach (self::TYPES as $type => $_) {
            $scores = array_filter($scoresByType[$type] ?? [], fn ($s) => $s !== null);
            if (! $scores) {
                continue;
            }
            $avg = array_sum($scores) / count($scores);
            $byType[$type] = round($avg, 2);
            $w = (float) ($weights[$type] ?? 0);
            $acc += $avg * $w;
            $wSum += $w;
        }
        $final = $wSum > 0 ? round($acc / $wSum, 2) : null;

        return ['final' => $final, 'by_type' => $byType, 'complete' => count($byType) === count(self::TYPES)];
    }

    /**
     * Nilai akhir per siswa per mapel dari koleksi Grade (dengan relasi component).
     *
     * @param  Collection<int,Grade>  $grades
     * @return array<int,array<int,array{final:?float,by_type:array,complete:bool}>> [student_id][subject_id]
     */
    public static function finalsFromGrades(Collection $grades, ?array $weights = null): array
    {
        $weights ??= self::weights();
        $grouped = [];
        foreach ($grades as $g) {
            $grouped[$g->student_id][$g->component->subject_id][$g->component->type][] = (float) $g->score;
        }
        $out = [];
        foreach ($grouped as $studentId => $subjects) {
            foreach ($subjects as $subjectId => $byType) {
                $out[$studentId][$subjectId] = self::finalScore($byType, $weights);
            }
        }

        return $out;
    }

    public static function predicate(?float $score): string
    {
        return match (true) {
            $score === null => '-',
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default => 'D',
        };
    }
}
