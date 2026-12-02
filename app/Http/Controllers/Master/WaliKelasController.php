<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use App\Models\HomeroomAssignment;
use App\Models\SchoolClass;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class WaliKelasController extends MasterController
{
    protected function model(): string { return HomeroomAssignment::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Wali Kelas', 'slug' => 'wali-kelas', 'with' => ['teacher', 'schoolClass', 'academicYear'],
            'columns' => ['Tahun Ajaran' => 'academicYear.name', 'Kelas' => 'schoolClass.name', 'Wali Kelas' => 'teacher.name'],
            'fields' => [
                ['name' => 'academic_year_id', 'label' => 'Tahun Ajaran', 'type' => 'select', 'required' => true, 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all(), 'default' => AcademicYear::active()?->id],
                ['name' => 'class_id', 'label' => 'Kelas', 'type' => 'select', 'required' => true, 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'teacher_id', 'label' => 'Guru', 'type' => 'select', 'required' => true, 'options' => fn () => Teacher::where('is_bk', false)->orderBy('name')->pluck('name', 'id')->all()],
            ],
            'search_rel' => ['teacher' => ['name'], 'schoolClass' => ['name']], 'order' => [['id', 'desc']],
            'filters' => ['academic_year_id' => ['label' => 'Tahun Ajaran', 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all()]],
        ];
    }

    protected function rules(?Model $item): array
    {
        $ay = request('academic_year_id');

        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['required', 'exists:classes,id', Rule::unique('homeroom_assignments', 'class_id')->where('academic_year_id', $ay)->ignore($item?->id)],
            'teacher_id' => ['required', 'exists:teachers,id', Rule::unique('homeroom_assignments', 'teacher_id')->where('academic_year_id', $ay)->ignore($item?->id)],
        ];
    }

    protected function describe(Model $item): string
    {
        return ($item->schoolClass->name ?? '-').' ← '.($item->teacher->name ?? '-');
    }

    protected function persist(array $data, ?Model $item): Model
    {
        $oldTeacher = $item?->teacher;
        $item = parent::persist($data, $item);
        $item->load('teacher.user');
        $this->syncRole($item->teacher);
        if ($oldTeacher && $oldTeacher->id !== $item->teacher_id) {
            $this->syncRole($oldTeacher->fresh());
        }

        return $item;
    }

    protected function remove(Model $item): void
    {
        $teacher = $item->teacher;
        $item->delete();
        $this->syncRole($teacher->fresh());
    }

    private function syncRole(Teacher $t): void
    {
        $t->user->update(['role_id' => \App\Models\Role::where('name', GuruController::resolveRole($t))->value('id')]);
    }
}
