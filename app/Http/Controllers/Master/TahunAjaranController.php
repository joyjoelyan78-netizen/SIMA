<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TahunAjaranController extends MasterController
{
    protected function model(): string { return AcademicYear::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Tahun Ajaran', 'slug' => 'tahun-ajaran',
            'columns' => ['Tahun Ajaran' => 'name', 'Mulai' => 'start_date', 'Selesai' => 'end_date', 'Aktif' => 'is_active'],
            'fields' => [
                ['name' => 'name', 'label' => 'Tahun Ajaran', 'required' => true, 'help' => 'Contoh: 2026/2027'],
                ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'required' => true],
                ['name' => 'is_active', 'label' => 'Jadikan tahun ajaran aktif', 'type' => 'checkbox'],
            ],
            'search' => ['name'], 'order' => [['start_date', 'desc']],
            'guards' => ['semesters' => 'semester'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'name')->ignore($item?->id)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
        ];
    }

    protected function persist(array $data, ?Model $item): Model
    {
        $item = parent::persist($data, $item);
        if ($item->is_active) {
            AcademicYear::where('id', '!=', $item->id)->update(['is_active' => false]);
        }

        return $item;
    }
}
