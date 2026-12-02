<?php

namespace App\Http\Controllers\Master;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SiswaController extends MasterController
{
    protected function model(): string { return Student::class; }

    protected function cfg(): array
    {
        $ay = AcademicYear::active();

        return [
            'title' => 'Siswa', 'slug' => 'siswa', 'with' => ['memberships.schoolClass'],
            'columns' => [
                'NIS' => 'nis', 'Nama' => 'name', 'L/P' => 'gender',
                'Kelas' => fn ($r) => $r->memberships->firstWhere('academic_year_id', $ay?->id)?->schoolClass?->name ?? '-',
                'No. HP Orang Tua' => 'parent_phone',
            ],
            'fields' => [
                ['name' => 'nis', 'label' => 'NIS', 'required' => true, 'help' => 'NIS dipakai sebagai username login.'],
                ['name' => 'nisn', 'label' => 'NISN'],
                ['name' => 'name', 'label' => 'Nama Lengkap', 'required' => true],
                ['name' => 'gender', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true, 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']],
                ['name' => 'birth_date', 'label' => 'Tanggal Lahir', 'type' => 'date'],
                ['name' => 'parent_name', 'label' => 'Nama Orang Tua/Wali'],
                ['name' => 'parent_phone', 'label' => 'No. HP Orang Tua/Wali'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
                ['name' => 'class_id', 'label' => 'Kelas (tahun ajaran aktif)', 'type' => 'select', 'virtual' => true,
                    'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all(),
                    'value' => fn ($i) => $i->exists ? $i->currentClass()?->id : null],
                ['name' => 'password', 'label' => 'Kata Sandi', 'type' => 'password', 'virtual' => true, 'help' => 'Kosongkan saat tambah: kata sandi awal = NIS. Kosongkan saat edit jika tidak diganti.'],
            ],
            'search' => ['nis', 'nisn', 'name'], 'order' => [['name', 'asc']],
            'filters' => [
                'class_id' => ['label' => 'Kelas', 'options' => fn () => SchoolClass::orderBy('name')->pluck('name', 'id')->all(),
                    'apply' => fn ($q, $v) => $q->whereHas('memberships', fn ($m) => $m->where('class_id', $v)->where('academic_year_id', AcademicYear::active()?->id))],
            ],
            'guards' => ['attendances' => 'absensi', 'grades' => 'nilai', 'violations' => 'pelanggaran', 'achievements' => 'prestasi', 'counselingRecords' => 'konseling'],
        ];
    }

    protected function rules(?Model $item): array
    {
        return [
            'nis' => ['required', 'alpha_dash', 'max:20', Rule::unique('students', 'nis')->ignore($item?->id), Rule::unique('users', 'username')->ignore($item?->user_id)],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nisn')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ];
    }

    protected function persist(array $data, ?Model $item): Model
    {
        $sd = collect($data)->only(['nis', 'nisn', 'name', 'gender', 'birth_date', 'parent_name', 'parent_phone', 'address'])->all();

        if ($item) {
            $item->update($sd);
            $u = ['name' => $data['name'], 'username' => $data['nis']];
            if (! empty($data['password'])) {
                $u['password'] = Hash::make($data['password']);
            }
            $item->user->update($u);
        } else {
            $user = User::create([
                'name' => $data['name'], 'username' => $data['nis'], 'password' => Hash::make($data['password'] ?: $data['nis']),
                'role_id' => Role::where('name', User::ROLE_SISWA)->value('id'), 'is_active' => true,
            ]);
            $item = Student::create($sd + ['user_id' => $user->id]);
        }

        $ay = AcademicYear::active();
        if ($ay && ! empty($data['class_id'])) {
            ClassMembership::updateOrCreate(['student_id' => $item->id, 'academic_year_id' => $ay->id], ['class_id' => $data['class_id']]);
        }

        return $item;
    }

    protected function remove(Model $item): void
    {
        $user = $item->user;
        $item->memberships()->delete();
        $item->delete();
        $user?->delete();
    }
}
