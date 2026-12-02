<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\TeachingSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman siswa: hanya data milik akun yang sedang login (tidak menerima ID dari URL). */
class StudentPortalController extends Controller
{
    private function me(Request $request)
    {
        $s = $request->user()->student;
        abort_unless($s, 404, 'Data siswa tidak ditemukan untuk akun ini.');

        return $s;
    }

    public function profil(Request $request): View
    {
        $student = $this->me($request)->load('user');

        return view('siswa.profil', ['student' => $student, 'class' => $student->currentClass()]);
    }

    public function jadwal(Request $request): View
    {
        $student = $this->me($request);
        $class = $student->currentClass();
        $sem = Semester::where('is_active', true)->first();
        $schedules = $class ? TeachingSchedule::with(['subject', 'teacher'])->where('class_id', $class->id)->where('semester_id', $sem?->id)
            ->orderBy('day_of_week')->orderBy('start_time')->get()->groupBy('day_of_week') : collect();

        return view('siswa.jadwal', compact('schedules', 'class'));
    }

    public function kehadiran(Request $request): View
    {
        $student = $this->me($request);
        $summary = $student->attendances()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $items = $student->attendances()->with('schedule.subject')->orderByDesc('date')->paginate(20);

        return view('siswa.kehadiran', ['summary' => $summary, 'items' => $items, 'total' => $summary->sum()]);
    }

    public function prestasi(Request $request): View
    {
        $student = $this->me($request);

        return view('siswa.prestasi', ['items' => $student->achievements()->with('type')->orderByDesc('date')->get()]);
    }
}
