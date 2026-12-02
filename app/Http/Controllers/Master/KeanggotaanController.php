<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class KeanggotaanController extends MasterController
{
    protected function model(): string { return ClassMembership::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Keanggotaan Kelas', 'slug' => 'keanggotaan', 'with' => ['student', 'schoolClass', 'academicYear'],
            'columns' => ['Tahun Ajaran' => 'academicYear.name', 'Kelas' => 'schoolClass.name', 'NIS' => 'student.nis', 'Siswa' => 'student.name'],
            'fields' => [
                ['name' => 'academic_year_id', 'label' => 'Tahun Ajaran', 'type' => 'select', 'required' => true, 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all(), 'default' => AcademicYear::active()?->id],
                ['name' => 'class_id', 'label' => 'Kelas', 'type' => 'select', 'required' => true, 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all()],
                ['name' => 'student_id', 'label' => 'Siswa', 'type' => 'select', 'required' => true, 'options' => fn () => Student::orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->nis.' — '.$s->name])->all()],
            ],
            'search_rel' => ['student' => ['name', 'nis']], 'order' => [['id', 'desc']],
            'filters' => [
                'academic_year_id' => ['label' => 'Tahun Ajaran', 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all()],
                'class_id' => ['label' => 'Kelas', 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all()],
            ],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'student_id' => ['required', 'exists:students,id', Rule::unique('class_memberships', 'student_id')->where('academic_year_id', request('academic_year_id'))->ignore($item?->id)],
        ];
    }

    protected function describe(Model $item): string
    {
        return ($item->student->name ?? '-').' → '.($item->schoolClass->name ?? '-');
    }
}
