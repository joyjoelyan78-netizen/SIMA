<?php

namespace Tests\Feature;

use App\Models\SpkCriterion;
use App\Models\SpkScheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_spk_index_after_seeding(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/spk')->assertOk()->assertSee('Pemilihan Siswa Terbaik');
    }

    public function test_seeded_criteria_weights_total_100_percent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        foreach (SpkScheme::all() as $scheme) {
            $this->assertEqualsWithDelta(1.0, (float) SpkCriterion::where('spk_scheme_id', $scheme->id)->sum('weight'), 0.0001, $scheme->name);
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $counts = [\App\Models\Student::count(), \App\Models\StudentAttendance::count(), \App\Models\Grade::count()];
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertSame($counts, [\App\Models\Student::count(), \App\Models\StudentAttendance::count(), \App\Models\Grade::count()]);
    }

    public function test_calculate_creates_ranked_results_and_snapshot(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $period = \App\Models\SpkPeriod::whereHas('scheme', fn ($q) => $q->where('code', 'best_teacher'))->firstOrFail();

        $run = app(\App\Services\SpkService::class)->calculate($period, $admin);

        $this->assertSame(5, $run->criteria()->count());
        $this->assertGreaterThan(0, $run->results()->where('is_complete', true)->count());
        $this->assertSame(1, (int) $run->results()->where('is_complete', true)->min('rank'));

        // mengubah bobot tidak mengubah snapshot run lama
        SpkCriterion::where('spk_scheme_id', $period->spk_scheme_id)->where('code', 'attendance')->update(['weight' => 0.5]);
        $this->assertEqualsWithDelta(0.25, (float) $run->criteria()->where('code', 'attendance')->value('weight'), 0.0001);
    }

    public function test_calculation_rejects_invalid_weights(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $period = \App\Models\SpkPeriod::whereHas('scheme', fn ($q) => $q->where('code', 'best_student'))->firstOrFail();
        SpkCriterion::where('spk_scheme_id', $period->spk_scheme_id)->where('code', 'academic')->update(['weight' => 0.9]);

        $this->expectException(\InvalidArgumentException::class);
        app(\App\Services\SpkService::class)->calculate($period, $admin);
    }
}
