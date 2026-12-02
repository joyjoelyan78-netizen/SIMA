<?php

namespace App\Support;

use App\Models\LeaveRequest;
use App\Models\SpkRun;
use App\Models\StudentAttendance;
use App\Models\TeachingSchedule;
use App\Models\User;
use Carbon\Carbon;

class Notifications
{
    /** @return array<int,array{text:string,url:string}> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }
        $out = [];

        if ($user->isAdmin()) {
            $n = LeaveRequest::where('status', 'pending')->count();
            if ($n) {
                $out[] = ['text' => "{$n} pengajuan izin/sakit guru menunggu persetujuan.", 'url' => route('izin.index')];
            }
        }
        if ($user->isAdmin() || $user->isBk()) {
            $n = SpkRun::where('status', 'pending_approval')->whereHas('period.scheme', function ($q) use ($user) {
                if (! $user->isAdmin()) {
                    $q->where('approver_role', $user->roleName());
                }
            })->count();
            if ($n) {
                $out[] = ['text' => "{$n} hasil SPK menunggu persetujuan.", 'url' => route('spk.index')];
            }
        }
        if ($user->canTeach()) {
            $today = Carbon::today();
            $schedules = TeachingSchedule::where('teacher_id', $user->teacher->id)->where('day_of_week', $today->dayOfWeekIso)
                ->whereTime('start_time', '<=', now()->format('H:i:s'))->get();
            $missing = 0;
            foreach ($schedules as $s) {
                if (! StudentAttendance::where('teaching_schedule_id', $s->id)->whereDate('date', $today)->exists()) {
                    $missing++;
                }
            }
            if ($missing) {
                $out[] = ['text' => "{$missing} jadwal hari ini belum diisi absensi siswanya.", 'url' => route('absensi-siswa.index')];
            }
        }

        return $out;
    }
}
