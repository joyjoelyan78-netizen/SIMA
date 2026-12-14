<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_GURU = 'guru';
    public const ROLE_SISWA = 'siswa';
    public const ROLE_WALI = 'wali_kelas';
    public const ROLE_BK = 'guru_bk';

    protected $fillable = ['name', 'username', 'email', 'password', 'role_id', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function roleName(): string
    {
        return $this->role->name ?? '';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleName(), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    /** Guru mapel (termasuk wali kelas) yang memiliki jadwal mengajar. */
    public function canTeach(): bool
    {
        return $this->hasRole(self::ROLE_GURU, self::ROLE_WALI) && $this->teacher !== null;
    }

    public function isBk(): bool
    {
        return $this->hasRole(self::ROLE_BK);
    }

    /** ID kelas yang diampu sebagai wali kelas pada tahun ajaran aktif. */
    public function homeroomClassIds(): array
    {
        if (! $this->teacher) {
            return [];
        }
        $ay = AcademicYear::active();

        return HomeroomAssignment::where('teacher_id', $this->teacher->id)
            ->when($ay, fn ($q) => $q->where('academic_year_id', $ay->id))
            ->pluck('class_id')->all();
    }
}
