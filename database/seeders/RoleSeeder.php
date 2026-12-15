<?php

namespace Database\Seeders;

use Modules\Auth\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (config('simpasar.roles') as $r) {
            Role::findOrCreate($r, 'web');
        }
        // Super Admin awal. GANTI kata sandi segera.
        $su = User::firstOrCreate(['email' => 'superadmin@simpasar.test'], [
            'nama' => 'Super Admin', 'kata_sandi' => env('SEED_PASSWORD', 'password123'), 'status' => 'aktif',
        ]);
        $su->syncRoles('super_admin');
    }
}
