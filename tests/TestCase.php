<?php

namespace Tests;

use App\Core\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Dipakai bila kelas tes memakai RefreshDatabase: peran wajib ada (FK core.users.role). */
    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function userWithRole(string $role): User
    {
        return User::factory()->role($role)->create();
    }
}
