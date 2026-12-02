<?php

namespace Tests\Unit;

use App\Services\GeoService;
use PHPUnit\Framework\TestCase;

class GeoServiceTest extends TestCase
{
    public function test_same_point_has_zero_distance(): void
    {
        $this->assertEqualsWithDelta(0, GeoService::haversine(-6.2, 106.8, -6.2, 106.8), 0.001);
    }

    public function test_one_degree_latitude_is_about_111_km(): void
    {
        $this->assertEqualsWithDelta(111195, GeoService::haversine(0, 0, 1, 0), 200);
    }

    public function test_short_distance_is_in_meters(): void
    {
        $d = GeoService::haversine(-6.2441, 106.9925, -6.2441, 106.9934); // ~0,0009 derajat bujur ≈ 100 m
        $this->assertGreaterThan(90, $d);
        $this->assertLessThan(110, $d);
    }
}
