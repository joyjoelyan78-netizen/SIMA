<?php

namespace App\Http\Controllers\Master;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class MapelController extends MasterController
{
    protected function model(): string { return Subject::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Mata Pelajaran', 'slug' => 'mapel',
            'columns' => ['Kode' => 'code', 'Mata Pelajaran' => 'name', 'KKM' => 'kkm'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode', 'required' => true],
                ['name' => 'name', 'label' => 'Nama Mata Pelajaran', 'required' => true],
                ['name' => 'kkm', 'label' => 'KKM', 'type' => 'number', 'required' => true, 'default' => 75],
            ],
            'search' => ['code', 'name'], 'order' => [['code', 'asc']],
            'guards' => ['schedules' => 'jadwal mengajar'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:255'],
            'kkm' => ['required', 'integer', 'between:0,100'],
        ];
    }
}
