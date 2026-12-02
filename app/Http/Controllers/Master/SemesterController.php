<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\TeachingSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class SemesterController extends MasterController
{
    protected function model(): string { return Semester::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Semester', 'slug' => 'semester', 'with' => ['academicYear'],
            'columns' => ['Tahun Ajaran' => 'academicYear.name', 'Semester' => 'name', 'Mulai' => 'start_date', 'Selesai' => 'end_date', 'Aktif' => 'is_active'],
            'fields' => [
                ['name' => 'academic_year_id', 'label' => 'Tahun Ajaran', 'type' => 'select', 'required' => true, 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all()],
                ['name' => 'name', 'label' => 'Semester', 'type' => 'select', 'required' => true, 'options' => ['Ganjil' => 'Ganjil', 'Genap' => 'Genap']],
                ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'required' => true],
                ['name' => 'is_active', 'label' => 'Jadikan semester aktif', 'type' => 'checkbox'],
            ],
            'search' => ['name'], 'order' => [['start_date', 'desc']],
            'filters' => ['academic_year_id' => ['label' => 'Tahun Ajaran', 'options' => fn () => AcademicYear::orderByDesc('start_date')->pluck('name', 'id')->all()]],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => ['required', Rule::in(['Ganjil', 'Genap']), Rule::unique('semesters', 'name')->where('academic_year_id', request('academic_year_id'))->ignore($item?->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
        ];
    }

    protected function blockers(Model $item): array
    {
        $n = TeachingSchedule::withTrashed()->where('semester_id', $item->id)->count();

        return $n ? ["jadwal mengajar ({$n})"] : [];
    }

    protected function describe(Model $item): string
    {
        return $item->name.' '.($item->academicYear->name ?? '');
    }

    protected function persist(array $data, ?Model $item): Model
    {
        $item = parent::persist($data, $item);
        if ($item->is_active) {
            Semester::where('id', '!=', $item->id)->update(['is_active' => false]);
            AcademicYear::where('id', $item->academic_year_id)->update(['is_active' => true]);
            AcademicYear::where('id', '!=', $item->academic_year_id)->update(['is_active' => false]);
        }

        return $item;
    }
}
