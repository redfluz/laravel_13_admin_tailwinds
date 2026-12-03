<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PagePermission;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $roleNames = ['admin', 'manager', 'viewer'];

        
        foreach ($roleNames as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        
        $pages = [
            ['name' => 'Users',            'route_path' => '/users',            'icon' => 'layout-list',         'order' => 10],
            ['name' => 'Roles',            'route_path' => '/roles',            'icon' => 'shield-check',        'order' => 20],
            ['name' => 'Pages',            'route_path' => '/pages',            'icon' => 'book-open',           'order' => 30],
            ['name' => 'Page Permissions', 'route_path' => '/page-permissions', 'icon' => 'sliders-horizontal',  'order' => 40],
            ['name' => 'Activity',         'route_path' => '/activity',         'icon' => 'activity',            'order' => 50],
        ];

        foreach ($pages as $attrs) {
            $page = Page::firstOrCreate(['route_path' => $attrs['route_path']], $attrs);
            Authorization::seedPermissionsForPage($page);
        }

        
        $admin = Role::where('name', 'admin')->where('guard_name', 'web')->first();

        PagePermission::where('role_id', $admin->id)->update([
            'can_read' => true,
            'can_add' => true,
            'can_update' => true,
            'can_remove' => true,
        ]);

        
        $accounts = [
            ['name' => 'Site Administrator', 'email' => 'admin@example.com',   'role' => 'admin'],
            ['name' => 'Content Manager',    'email' => 'manager@example.com', 'role' => 'manager'],
            ['name' => 'Read Only',          'email' => 'viewer@example.com',  'role' => 'viewer'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => bcrypt('password'),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$account['role']]);
        }

        $this->call(MessageSeeder::class);
    }
}
