<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Kalkulator Simple Additive Weighting (SAW) murni (tanpa akses database).
 *
 * Benefit : Rij = Xij / Max(Xj)
 * Cost    : Rij = Min(Xj) / Xij
 * Preferensi: Vi = Σ (Wj × Rij)
 *
 * - Kandidat dengan nilai NULL pada kriteria mana pun dianggap TIDAK LENGKAP
 *   dan tidak dimasukkan perhitungan (NULL tidak pernah dianggap 0).
 * - Max/Min kolom hanya dihitung dari kandidat yang lengkap.
 * - Nilai seri diberi peringkat sama (competition ranking: 1,2,2,4) dan ditandai.
 */
class SawCalculator
{
    public const WEIGHT_TOLERANCE = 0.0001;
    public const PRECISION = 6;

    /**
     * @param  array<string,array{weight:float|int|string,type:string,name?:string}>  $criteria  kunci = kode kriteria
     * @param  array<int|string,array<string,float|int|string|null>>  $alternatives  kunci = id kandidat, nilai = [kode => nilai mentah|null]
     * @param  array<int|string,string>  $labels  label untuk urutan tie-break tampilan (opsional)
     * @return array{
     *   criteria:array, complete:array, incomplete:array, max:array, min:array,
     *   normalized:array, weighted:array, preference:array, ranking:array, results:array
     * }
     */
    public function calculate(array $criteria, array $alternatives, array $labels = []): array
    {
        $this->validateCriteria($criteria);

        $complete = [];
        $incomplete = [];
        foreach ($alternatives as $id => $values) {
            $missing = [];
            foreach ($criteria as $code => $_) {
                $v = $values[$code] ?? null;
                if ($v === null || $v === '' || ! is_numeric($v)) {
                    $missing[] = $code;
                } elseif ((float) $v < 0) {
                    throw new InvalidArgumentException("Nilai kriteria {$code} untuk kandidat {$id} tidak boleh negatif.");
                }
            }
            if ($missing) {
                $incomplete[$id] = $missing;
            } else {
                $complete[$id] = array_map(fn ($c) => (float) $values[$c], array_combine(array_keys($criteria), array_keys($criteria)));
            }
        }

        // Max & Min tiap kolom (hanya dari kandidat lengkap)
        $max = [];
        $min = [];
        foreach ($criteria as $code => $_) {
            $col = array_column($complete, $code);
            $max[$code] = $col ? max($col) : null;
            $min[$code] = $col ? min($col) : null;
        }

        $normalized = [];
        $weighted = [];
        $preference = [];
        foreach ($complete as $id => $values) {
            $v = 0.0;
            foreach ($criteria as $code => $c) {
                $x = $values[$code];
                $r = $this->normalize($x, $c['type'], $max[$code], $min[$code]);
                $w = (float) $c['weight'];
                $normalized[$id][$code] = $r;
                $weighted[$id][$code] = $w * $r;
                $v += $w * $r;
            }
            $preference[$id] = $v;
        }

        [$ranking, $results] = $this->rank($preference, $labels);

        return [
            'criteria' => $criteria,
            'complete' => $complete,
            'incomplete' => $incomplete,
            'max' => $max,
            'min' => $min,
            'normalized' => $normalized,
            'weighted' => $weighted,
            'preference' => $preference,
            'ranking' => $ranking,
            'results' => $results,
        ];
    }

    /** Normalisasi satu nilai, aman terhadap pembagian dengan nol. */
    public function normalize(float $x, string $type, ?float $max, ?float $min): float
    {
        if ($type === 'cost') {
            if ($min === null) {
                return 0.0;
            }
            if ($x == 0.0) {
                // x = 0 pasti nilai minimum -> terbaik untuk cost
                return 1.0;
            }

            return $min / $x;
        }

        // benefit
        if ($max === null || $max == 0.0) {
            return 0.0; // seluruh kolom bernilai 0 -> tidak ada pembeda
        }

        return $x / $max;
    }

    /** Validasi bobot: tiap bobot 0..1, total harus 1 (100%). */
    public function validateCriteria(array $criteria): void
    {
        if (! $criteria) {
            throw new InvalidArgumentException('Kriteria belum diatur.');
        }
        $sum = 0.0;
        foreach ($criteria as $code => $c) {
            if (! isset($c['weight'], $c['type']) || ! in_array($c['type'], ['benefit', 'cost'], true)) {
                throw new InvalidArgumentException("Kriteria {$code} tidak valid (butuh weight dan type benefit/cost).");
            }
            $w = (float) $c['weight'];
            if ($w < 0 || $w > 1) {
                throw new InvalidArgumentException("Bobot kriteria {$code} harus di antara 0 dan 1.");
            }
            $sum += $w;
        }
        if (abs($sum - 1.0) > self::WEIGHT_TOLERANCE) {
            throw new InvalidArgumentException('Total bobot harus 100% (1). Total saat ini: '.round($sum * 100, 2).'%.');
        }
    }

    /**
     * Peringkat kompetisi (1,2,2,4). Nilai dibulatkan ke PRECISION desimal sebelum dibandingkan
     * agar selisih floating point tidak membuat seri palsu/hilang.
     *
     * @return array{0:array<int,int|string>,1:array<int|string,array{preference:float,rank:int,tied:bool}>}
     */
    public function rank(array $preference, array $labels = []): array
    {
        $ids = array_keys($preference);
        usort($ids, function ($a, $b) use ($preference, $labels) {
            $pa = round($preference[$a], self::PRECISION);
            $pb = round($preference[$b], self::PRECISION);
            if ($pa !== $pb) {
                return $pb <=> $pa;
            }

            return strcmp((string) ($labels[$a] ?? $a), (string) ($labels[$b] ?? $b)); // urutan tampil deterministik saja
        });

        $results = [];
        $rank = 0;
        $prev = null;
        foreach ($ids as $i => $id) {
            $p = round($preference[$id], self::PRECISION);
            if ($prev === null || $p !== $prev) {
                $rank = $i + 1;
            }
            $results[$id] = ['preference' => $p, 'rank' => $rank, 'tied' => false];
            $prev = $p;
        }
        $count = array_count_values(array_column($results, 'rank'));
        foreach ($results as $id => $r) {
            $results[$id]['tied'] = $count[$r['rank']] > 1;
        }

        return [$ids, $results];
    }
}
