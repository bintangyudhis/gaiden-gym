<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['kelola member', 'kelola paket', 'kelola kelas', 'kelola keuangan', 'check-in member'] as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate('admin')->givePermissionTo(Permission::all());
        Role::findOrCreate('staff')->givePermissionTo(['kelola member', 'kelola kelas', 'check-in member']);
        Role::findOrCreate('member');
    }
}
