<?php

namespace App\Http\Controllers\Master;

use App\Models\AchievementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class JenisPrestasiController extends MasterController
{
    protected function model(): string { return AchievementType::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Jenis Prestasi', 'slug' => 'prestasi-jenis',
            'columns' => ['Nama' => 'name', 'Poin Default' => 'default_points'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Jenis Prestasi', 'required' => true],
                ['name' => 'default_points', 'label' => 'Poin Default', 'type' => 'number', 'required' => true, 'default' => 10],
            ],
            'search' => ['name'], 'order' => [['name', 'asc']],
            'guards' => ['achievements' => 'data prestasi'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('achievement_types', 'name')->ignore($item?->id)],
            'default_points' => ['required', 'integer', 'between:0,100'],
        ];
    }
}
