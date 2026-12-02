<?php

namespace App\Http\Controllers\Master;

use App\Models\Major;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class KelasController extends MasterController
{
    protected function model(): string { return SchoolClass::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Kelas', 'slug' => 'kelas', 'with' => ['major'],
            'columns' => ['Nama Kelas' => 'name', 'Tingkat' => 'grade_level', 'Jurusan' => 'major.name', 'Jumlah Siswa' => fn ($r) => $r->memberships()->count()],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Kelas', 'required' => true, 'help' => 'Contoh: X RPL 1'],
                ['name' => 'grade_level', 'label' => 'Tingkat', 'type' => 'select', 'required' => true, 'options' => [10 => 'X (10)', 11 => 'XI (11)', 12 => 'XII (12)']],
                ['name' => 'major_id', 'label' => 'Jurusan', 'type' => 'select', 'required' => true, 'options' => fn () => Major::orderBy('name')->pluck('name', 'id')->all()],
            ],
            'search' => ['name'], 'order' => [['grade_level', 'asc'], ['name', 'asc']],
            'filters' => [
                'grade_level' => ['label' => 'Tingkat', 'options' => [10 => 'X', 11 => 'XI', 12 => 'XII']],
                'major_id' => ['label' => 'Jurusan', 'options' => fn () => Major::orderBy('name')->pluck('name', 'id')->all()],
            ],
            'guards' => ['memberships' => 'anggota kelas', 'schedules' => 'jadwal mengajar', 'homeroomAssignments' => 'wali kelas'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:40', Rule::unique('classes', 'name')->ignore($item?->id)],
            'grade_level' => ['required', Rule::in([10, 11, 12])],
            'major_id' => ['required', 'exists:majors,id'],
        ];
    }
}
