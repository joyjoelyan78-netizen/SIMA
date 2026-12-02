<?php

namespace App\Http\Controllers\Master;

use App\Models\Major;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class JurusanController extends MasterController
{
    protected function model(): string { return Major::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Jurusan', 'slug' => 'jurusan',
            'columns' => ['Kode' => 'code', 'Nama Jurusan' => 'name', 'Jumlah Kelas' => fn ($r) => $r->classes()->count()],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode', 'required' => true],
                ['name' => 'name', 'label' => 'Nama Jurusan', 'required' => true],
            ],
            'search' => ['code', 'name'], 'order' => [['code', 'asc']],
            'guards' => ['classes' => 'kelas'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('majors', 'code')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
