<?php

namespace App\Http\Controllers\Master;

use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class JenisPelanggaranController extends MasterController
{
    protected function model(): string { return ViolationType::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Jenis Pelanggaran', 'slug' => 'pelanggaran-jenis',
            'columns' => ['Nama' => 'name', 'Kategori' => 'category', 'Bobot Poin' => 'points'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Pelanggaran', 'required' => true],
                ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'required' => true, 'options' => ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat']],
                ['name' => 'points', 'label' => 'Bobot Poin', 'type' => 'number', 'required' => true],
            ],
            'search' => ['name'], 'order' => [['category', 'asc'], ['name', 'asc']],
            'filters' => ['category' => ['label' => 'Kategori', 'options' => ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat']]],
            'guards' => ['violations' => 'catatan pelanggaran'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('violation_types', 'name')->ignore($item?->id)],
            'category' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'points' => ['required', 'integer', 'between:1,100'],
        ];
    }
}
