<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesStudentRecords
{
    /** ID siswa yang boleh dipilih/dilihat user. null = semua. */
    protected function visibleStudentIds(User $user): ?array
    {
        if ($user->isAdmin() || $user->isBk()) {
            return null;
        }
        abort_unless($user->canTeach(), 403);
        $ay = AcademicYear::active();
        $sem = Semester::where('is_active', true)->first();
        $classIds = TeachingSchedule::where('teacher_id', $user->teacher->id)->where('semester_id', $sem?->id)->pluck('class_id')
            ->merge($user->homeroomClassIds())->unique()->all();

        return ClassMembership::whereIn('class_id', $classIds)->where('academic_year_id', $ay?->id)->pluck('student_id')->all();
    }

    protected function studentOptions(User $user)
    {
        $ids = $this->visibleStudentIds($user);
        $ay = AcademicYear::active();
        $classOf = ClassMembership::where('academic_year_id', $ay?->id)->with('schoolClass')->get()->keyBy('student_id');

        return Student::when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get()
            ->mapWithKeys(fn ($s) => [$s->id => $s->nis.' — '.$s->name.' ('.($classOf[$s->id]->schoolClass->name ?? '-').')']);
    }

    protected function assertStudentAllowed(User $user, int $studentId): void
    {
        $ids = $this->visibleStudentIds($user);
        abort_if($ids !== null && ! in_array($studentId, $ids, true), 403, 'Anda tidak berwenang mencatat data untuk siswa ini.');
    }

    protected function storeEvidence(Request $request, string $dir, ?string $old = null): ?string
    {
        if (! $request->hasFile('evidence')) {
            return $old;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return $request->file('evidence')->store($dir, 'local');
    }

    protected function evidenceRules(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'];
    }
}
