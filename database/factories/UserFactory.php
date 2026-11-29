<?php

namespace Database\Factories;

use App\Core\Models\Role;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nim_nip' => (string) fake()->unique()->numerify('2251502001#####'),
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@student.ub.ac.id',
            'role' => Role::MAHASISWA,
        ];
    }

    public function role(string $role, ?string $unit = null): static
    {
        return $this->state(fn () => ['role' => $role, 'unit' => $unit]);
    }
}
