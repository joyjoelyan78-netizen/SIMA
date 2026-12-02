<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use App\Models\HomeroomAssignment;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class GuruController extends MasterController
{
    protected function model(): string { return Teacher::class; }

    protected function cfg(): array
    {
        return [
            'title' => 'Guru', 'slug' => 'guru', 'with' => ['user.role'],
            'columns' => ['NIP' => 'nip', 'Nama' => 'name', 'L/P' => 'gender', 'Username' => 'user.username', 'Peran' => 'user.role.label', 'Guru BK' => 'is_bk'],
            'fields' => [
                ['name' => 'nip', 'label' => 'NIP', 'required' => true],
                ['name' => 'name', 'label' => 'Nama Lengkap', 'required' => true],
                ['name' => 'gender', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true, 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']],
                ['name' => 'phone', 'label' => 'No. HP'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
                ['name' => 'is_bk', 'label' => 'Guru BK (Bimbingan Konseling)', 'type' => 'checkbox'],
                ['name' => 'username', 'label' => 'Username Login', 'required' => true, 'virtual' => true, 'value' => fn ($i) => $i->user?->username],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'virtual' => true, 'value' => fn ($i) => $i->user?->email],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'virtual' => true, 'help' => 'Wajib saat tambah. Kosongkan saat edit jika tidak diganti.'],
            ],
            'search' => ['nip', 'name'], 'order' => [['name', 'asc']],
            'filters' => ['is_bk' => ['label' => 'Guru BK', 'options' => [1 => 'Ya', 0 => 'Bukan']]],
            'guards' => ['schedules' => 'jadwal mengajar', 'homeroomAssignments' => 'wali kelas', 'evaluations' => 'evaluasi'],
        ];
    }

    protected function rules(?Model $item): array
    {
        $uid = $item?->user_id;

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('teachers', 'nip')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_bk' => ['boolean'],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($uid)],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($uid)],
            'password' => [$item ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
        ];
    }

    public static function resolveRole(Teacher $t): string
    {
        if ($t->is_bk) {
            return User::ROLE_BK;
        }
        $ay = AcademicYear::active();
        $homeroom = HomeroomAssignment::where('teacher_id', $t->id)->when($ay, fn ($q) => $q->where('academic_year_id', $ay->id))->exists();

        return $homeroom ? User::ROLE_WALI : User::ROLE_GURU;
    }

    protected function persist(array $data, ?Model $item): Model
    {
        $teacherData = collect($data)->only(['nip', 'name', 'gender', 'phone', 'address', 'is_bk'])->all();
        $userData = ['name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'] ?? null];
        if (! empty($data['password'])) {
            $userData['password'] = Hash::make($data['password']);
        }

        if ($item) {
            $item->update($teacherData);
            $item->user->update($userData);
        } else {
            $user = User::create($userData + ['role_id' => Role::where('name', User::ROLE_GURU)->value('id'), 'is_active' => true]);
            $item = Teacher::create($teacherData + ['user_id' => $user->id]);
        }
        $item->user->update(['role_id' => Role::where('name', self::resolveRole($item))->value('id')]);

        return $item;
    }

    protected function remove(Model $item): void
    {
        $user = $item->user;
        $item->delete();
        $user?->delete();
    }
}
