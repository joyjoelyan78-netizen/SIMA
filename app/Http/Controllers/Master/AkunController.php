<?php

namespace App\Http\Controllers\Master;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AkunController extends MasterController
{
    protected function model(): string { return User::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Akun Pengguna', 'slug' => 'akun', 'with' => ['role'],
            'columns' => ['Nama' => 'name', 'Username' => 'username', 'Email' => 'email', 'Peran' => 'role.label', 'Aktif' => 'is_active', 'Login Terakhir' => 'last_login_at'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama', 'required' => true],
                ['name' => 'username', 'label' => 'Username', 'required' => true],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
                ['name' => 'role_id', 'label' => 'Peran', 'type' => 'select', 'required' => true, 'options' => fn () => Role::orderBy('id')->pluck('label', 'id')->all()],
                ['name' => 'is_active', 'label' => 'Akun aktif', 'type' => 'checkbox', 'default' => true],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'help' => 'Wajib saat tambah. Kosongkan saat edit jika tidak diganti.'],
            ],
            'search' => ['name', 'username', 'email'], 'order' => [['name', 'asc']],
            'filters' => ['role_id' => ['label' => 'Peran', 'options' => fn () => Role::orderBy('id')->pluck('label', 'id')->all()]],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($item?->id)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($item?->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['boolean'],
            'password' => [$item ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
        ];
    }

    protected function persist(array $data, ?Model $item): Model
    {
        if ($item && $item->id === Auth::id() && (! $data['is_active'] || (int) $data['role_id'] !== $item->role_id)) {
            abort(422, 'Anda tidak dapat menonaktifkan atau mengubah peran akun Anda sendiri.');
        }
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        return parent::persist($data, $item);
    }

    protected function blockers(Model $item): array
    {
        $out = [];
        if ($item->id === Auth::id()) {
            $out[] = 'akun yang sedang Anda pakai';
        }
        if ($item->teacher || $item->student) {
            $out[] = 'data guru/siswa (hapus melalui menu Guru/Siswa)';
        }

        return $out;
    }

    protected function describe(Model $item): string
    {
        return $item->username;
    }
}
