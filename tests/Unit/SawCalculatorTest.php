<?php

namespace Tests\Unit;

use App\Services\SawCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SawCalculatorTest extends TestCase
{
    private function criteria(): array
    {
        return ['a' => ['weight' => 0.5, 'type' => 'benefit'], 'b' => ['weight' => 0.3, 'type' => 'benefit'], 'c' => ['weight' => 0.2, 'type' => 'cost']];
    }

    public function test_benefit_and_cost_normalization_and_preference(): void
    {
        $r = (new SawCalculator)->calculate($this->criteria(), [
            1 => ['a' => 80, 'b' => 90, 'c' => 2],
            2 => ['a' => 100, 'b' => 60, 'c' => 4],
            3 => ['a' => 50, 'b' => 30, 'c' => 8],
        ]);
        // max a=100, max b=90, min c=2
        $this->assertEqualsWithDelta(0.8, $r['normalized'][1]['a'], 1e-9);
        $this->assertEqualsWithDelta(1.0, $r['normalized'][1]['c'], 1e-9);
        $this->assertEqualsWithDelta(0.5, $r['normalized'][2]['c'], 1e-9);
        $this->assertEqualsWithDelta(0.5 * 0.8 + 0.3 * 1 + 0.2 * 1, $r['preference'][1], 1e-9);
        $this->assertSame(1, $r['results'][1]['rank']);
        $this->assertSame(3, $r['results'][3]['rank']);
    }

    public function test_incomplete_candidate_is_excluded_and_not_treated_as_zero(): void
    {
        $r = (new SawCalculator)->calculate($this->criteria(), [1 => ['a' => 80, 'b' => 90, 'c' => 2], 2 => ['a' => 100, 'b' => null, 'c' => 4]]);
        $this->assertArrayHasKey(2, $r['incomplete']);
        $this->assertSame(['b'], $r['incomplete'][2]);
        $this->assertArrayNotHasKey(2, $r['results']);
        $this->assertEqualsWithDelta(1.0, $r['normalized'][1]['a'], 1e-9); // max hanya dari kandidat lengkap (80)
    }

    public function test_ties_share_rank(): void
    {
        $r = (new SawCalculator)->calculate($this->criteria(), [
            1 => ['a' => 100, 'b' => 100, 'c' => 1], 2 => ['a' => 100, 'b' => 100, 'c' => 1], 3 => ['a' => 10, 'b' => 10, 'c' => 5],
        ]);
        $this->assertSame(1, $r['results'][1]['rank']);
        $this->assertSame(1, $r['results'][2]['rank']);
        $this->assertTrue($r['results'][1]['tied']);
        $this->assertSame(3, $r['results'][3]['rank']);
    }

    public function test_division_by_zero_is_safe(): void
    {
        $r = (new SawCalculator)->calculate($this->criteria(), [1 => ['a' => 0, 'b' => 0, 'c' => 0], 2 => ['a' => 0, 'b' => 0, 'c' => 0]]);
        $this->assertEqualsWithDelta(0.0, $r['normalized'][1]['a'], 1e-9);
        $this->assertEqualsWithDelta(1.0, $r['normalized'][1]['c'], 1e-9);
        $this->assertEqualsWithDelta(0.2, $r['preference'][1], 1e-9);
    }

    public function test_weights_must_total_one(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SawCalculator)->calculate(['a' => ['weight' => 0.5, 'type' => 'benefit']], [1 => ['a' => 1]]);
    }

    public function test_negative_value_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SawCalculator)->calculate(['a' => ['weight' => 1, 'type' => 'benefit']], [1 => ['a' => -1]]);
    }
}
