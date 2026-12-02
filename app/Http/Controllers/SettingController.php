<?php

namespace App\Http\Controllers;

use App\Models\GradeWeight;
use App\Models\SchoolSetting;
use App\Services\ActivityLogger;
use App\Services\GradeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $setting = SchoolSetting::query()->first() ?? new SchoolSetting(SchoolSetting::current()->getAttributes());

        return view('pengaturan.edit', ['setting' => $setting, 'weights' => GradeCalculator::weights(), 'types' => GradeCalculator::TYPES]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'attendance_radius_m' => ['required', 'integer', 'between:10,5000'],
            'max_gps_accuracy_m' => ['required', 'integer', 'between:10,1000'],
            'late_tolerance_min' => ['required', 'integer', 'between:0,120'],
            'student_edit_window_hours' => ['required', 'integer', 'between:0,720'],
            'weights' => ['required', 'array'],
            'weights.*' => ['required', 'numeric', 'between:0,100'],
        ]);

        $sum = 0;
        foreach (array_keys(GradeCalculator::TYPES) as $t) {
            $sum += (float) ($data['weights'][$t] ?? 0);
        }
        if (abs($sum - 100) > 0.01) {
            throw ValidationException::withMessages(['weights' => 'Total bobot penilaian harus 100% (saat ini '.round($sum, 2).'%).']);
        }

        DB::transaction(function () use ($data) {
            $setting = SchoolSetting::query()->first() ?? new SchoolSetting;
            $setting->fill(collect($data)->except('weights')->all())->save();
            foreach (GradeCalculator::TYPES as $t => $_) {
                GradeWeight::updateOrCreate(['type' => $t], ['weight' => $data['weights'][$t]]);
            }
            ActivityLogger::log('ubah', 'pengaturan', 'Mengubah pengaturan sekolah & bobot penilaian', $setting);
        });

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
