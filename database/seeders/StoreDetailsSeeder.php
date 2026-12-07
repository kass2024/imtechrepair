<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ServiceOffering;
use Illuminate\Database\Seeder;

class StoreDetailsSeeder extends Seeder
{
    public function run(): void
    {
        $accessories = Category::where('slug', 'accessories')->value('id');
        $storage = Category::where('slug', 'storage')->value('id');

        foreach ([
            ['chargers', 'Chargers', 'cable', $accessories],
            ['external-hard-drives', 'External hard drives', 'hard-drive', $storage],
            ['drive-enclosures', 'External drive enclosures', 'hard-drive', $storage],
        ] as [$slug, $name, $icon, $parent]) {
            Category::firstOrCreate(compact('slug'), ['name' => $name, 'icon' => $icon, 'parent_id' => $parent]);
        }

        foreach ([
            ['liquid-damage-repair', 'Liquid damage repair', 'Inspection and repair assessment for laptops and computers exposed to spills or moisture.'],
            ['power-reset', 'Power reset', 'Help with computers that will not start, charge, or recover from a power fault.'],
            ['bios-upgrade', 'BIOS upgrade', 'Firmware update assessment for compatible computers, including a check of the exact device model.'],
            ['bios-password-reset', 'BIOS password reset', 'In-store assistance for eligible devices. Please bring proof of ownership.'],
        ] as [$slug, $name, $description]) {
            ServiceOffering::firstOrCreate(compact('slug'), [
                'name' => $name,
                'description' => $description,
                'icon' => 'wrench',
                'remote' => false,
                'onsite' => false,
                'workshop' => true,
                'active' => true,
            ]);
        }
    }
}
