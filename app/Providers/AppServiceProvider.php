<?php

namespace App\Providers;

use App\Models\Achievement;
use App\Models\CounselingRecord;
use App\Models\GradeComponent;
use App\Models\LeaveRequest;
use App\Models\SpkPeriod;
use App\Models\SpkRun;
use App\Models\Student;
use App\Models\StudentViolation;
use App\Models\TeachingSchedule;
use App\Policies\AchievementPolicy;
use App\Policies\CounselingRecordPolicy;
use App\Policies\GradeComponentPolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\SpkPeriodPolicy;
use App\Policies\SpkRunPolicy;
use App\Policies\StudentPolicy;
use App\Policies\StudentViolationPolicy;
use App\Policies\TeachingSchedulePolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(TeachingSchedule::class, TeachingSchedulePolicy::class);
        Gate::policy(GradeComponent::class, GradeComponentPolicy::class);
        Gate::policy(CounselingRecord::class, CounselingRecordPolicy::class);
        Gate::policy(StudentViolation::class, StudentViolationPolicy::class);
        Gate::policy(Achievement::class, AchievementPolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(SpkPeriod::class, SpkPeriodPolicy::class);
        Gate::policy(SpkRun::class, SpkRunPolicy::class);

        // Admin boleh melakukan semua hal kecuali yang sengaja dibatasi policy (before() mengembalikan null)
    }
}
