<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // 1️⃣ Roles
        $adminRole = Role::create(['name' => 'admin', 'description' => 'Administrator']);
        $managerRole = Role::create(['name' => 'manager', 'description' => 'Manager']);
        $customerRole = Role::create(['name' => 'customer', 'description' => 'Customer']);

        // 2️⃣ Permissions
        $permissions = [
            'create_task', 'update_task', 'delete_task', 'view_task',
            'create_note', 'update_note', 'delete_note', 'view_note',
            'create_tag', 'update_tag', 'delete_tag', 'view_tag',
        ];

        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm, 'description' => $perm]);
        }

        // 3️⃣ Assign all permissions to admin
        $adminRole->permissions()->sync(Permission::all()->pluck('id')->toArray());

        // 4️⃣ Create Admin User
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $admin->roles()->sync([$adminRole->id]);
    }
}
