<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => 'u'.Str::lower(Str::random(8)),
            'email' => null,
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => fn () => Role::firstOrCreate(['name' => 'siswa'], ['label' => 'Siswa'])->id,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(string $name): static
    {
        return $this->state(fn () => ['role_id' => Role::firstOrCreate(['name' => $name], ['label' => ucfirst($name)])->id]);
    }
}
