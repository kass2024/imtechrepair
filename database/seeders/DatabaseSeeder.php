<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceOffering;
use App\Support\StoreSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StoreSettings::PERMISSIONS as $name) {
            Permission::firstOrCreate(compact('name'));
        }
        $roles = [
            'Super Administrator' => StoreSettings::PERMISSIONS,
            'Administrator' => array_diff(StoreSettings::PERMISSIONS, ['users']),
            'Store Manager' => ['dashboard', 'products', 'inventory', 'orders', 'bookings', 'messages', 'shipping', 'promotions', 'customers', 'reports', 'content'],
            'Inventory Manager' => ['dashboard', 'products', 'inventory'],
            'Sales Manager' => ['dashboard', 'orders', 'reports', 'promotions'],
            'Finance Officer' => ['dashboard', 'orders', 'payments', 'reports'],
            'Customer Support Officer' => ['dashboard', 'orders', 'bookings', 'messages', 'customers'],
        ];
        foreach ($roles as $name => $permissions) {
            $role = Role::firstOrCreate(compact('name'));
            $role->permissions()->sync(Permission::whereIn('name', $permissions)->pluck('id'));
        }

        foreach (['Laptops' => 'laptop', 'Monitors' => 'monitor', 'Accessories' => 'headphones', 'Storage' => 'hard-drive',
            'Networking' => 'router', 'Cables' => 'cable', 'Desktops' => 'cpu', 'Printers' => 'printer', 'Components' => 'cpu'] as $name => $icon) {
            Category::firstOrCreate(['slug' => Str::slug($name)], compact('name', 'icon'));
        }
        foreach ([
            ['Remote IT support', 'Troubleshooting and everyday software assistance for computers, wherever you work.', 'headphones', true, false],
            ['On-call assistance', 'Request a call to discuss an IT issue and arrange the next step.', 'phone', true, false],
            ['Computer repair', 'Diagnosis and repair advice for laptop or desktop faults, startup issues and slow performance.', 'wrench', true, true],
            ['Software installation', 'Help installing, updating and configuring software on your devices.', 'download', true, true],
            ['Network setup and support', 'Assistance with Wi-Fi, routers, connectivity and network configuration.', 'router', true, true],
            ['On-site technician visit', 'A technician visit for issues that need hands-on diagnosis or setup.', 'map-pin', false, true],
        ] as [$name,$description,$icon,$remote,$onsite]) {
            ServiceOffering::firstOrCreate(['slug' => Str::slug($name)], compact('name', 'description', 'icon', 'remote', 'onsite') + ['active' => true]);
        }
        $this->call([StoreDetailsSeeder::class, StarterCatalogSeeder::class]);

        foreach (PolicyDrafts::all() as $title => $body) {
            $draft = 'DRAFT — business and legal review required.'.PHP_EOL.PHP_EOL.$body;
            $page = Page::firstOrCreate(['slug' => Str::slug($title)], ['title' => $title, 'body' => $draft, 'published' => false]);
            if (! $page->published && $page->body === 'DRAFT — business and legal review required. Add approved business terms, contact information and the applicable customer procedures before publishing.') {
                $page->update(['body' => $draft]);
            }
        }
        Page::firstOrCreate(['slug' => 'about'], ['title' => 'About us', 'published' => true,
            'body' => 'We offer electronics, computer accessories and IT support in South Africa. Browse our products online or request remote assistance, a repair assessment or an on-site technician visit.']);
    }
}
