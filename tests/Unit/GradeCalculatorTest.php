<?php

namespace Tests\Unit;

use App\Services\GradeCalculator;
use PHPUnit\Framework\TestCase;

class GradeCalculatorTest extends TestCase
{
    private array $weights = ['tugas' => 20, 'kuis' => 10, 'ulangan_harian' => 20, 'uts' => 25, 'uas' => 25];

    public function test_final_score_with_all_components(): void
    {
        $r = GradeCalculator::finalScore(['tugas' => [80, 90], 'kuis' => [70], 'ulangan_harian' => [80], 'uts' => [90], 'uas' => [100]], $this->weights);
        // 85*20 + 70*10 + 80*20 + 90*25 + 100*25 = 1700+700+1600+2250+2500 = 8750 / 100
        $this->assertEqualsWithDelta(87.5, $r['final'], 0.001);
        $this->assertTrue($r['complete']);
    }

    public function test_missing_type_is_not_zero_and_weights_renormalize(): void
    {
        $r = GradeCalculator::finalScore(['tugas' => [80], 'uts' => [100]], $this->weights);
        // (80*20 + 100*25) / 45
        $this->assertEqualsWithDelta((1600 + 2500) / 45, $r['final'], 0.01);
        $this->assertFalse($r['complete']);
    }

    public function test_no_scores_returns_null(): void
    {
        $this->assertNull(GradeCalculator::finalScore([], $this->weights)['final']);
    }

    public function test_predicate(): void
    {
        $this->assertSame('A', GradeCalculator::predicate(91));
        $this->assertSame('C', GradeCalculator::predicate(72));
        $this->assertSame('-', GradeCalculator::predicate(null));
    }
}
