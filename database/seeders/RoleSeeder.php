<?php

namespace Database\Seeders;

use App\Core\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Role::ALL as $code) {
            Role::query()->updateOrCreate(['code' => $code], ['name' => config("filkomhub.roles.{$code}")]);
        }
    }
}
