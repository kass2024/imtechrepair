<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Support\StoreSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use LogicException;

class DemoStoreSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('The sample catalogue can only be seeded in local or testing environments.');
        }
        app(StoreSettings::class)->save(['cod' => '1']);
        ShippingRate::firstOrCreate(['name' => 'Collection by arrangement'], ['type' => 'pickup', 'active' => true]);
        $brand = Brand::firstOrCreate(['slug' => 'demo-electronics'], ['name' => 'Demo Electronics']);
        foreach ([
            ['14″ Pro Laptop', 'laptops', 'DEMO-LAP-14', 'demo-laptop.webp', 1299900, 1149900, 8, 'A portable 14-inch laptop for everyday work and study.', ['Display' => '14-inch Full HD', 'Memory' => '16 GB', 'Storage' => '512 GB SSD']],
            ['Wireless Over-Ear Headphones', 'accessories', 'DEMO-AUD-01', 'demo-headphones.webp', 149900, null, 13, 'Comfortable wireless headphones with a foldable design.', ['Connection' => 'Bluetooth', 'Design' => 'Over-ear']],
            ['Compact Mechanical Keyboard', 'accessories', 'DEMO-KEY-01', 'demo-keyboard.webp', 119900, null, 16, 'A compact wired keyboard with tactile mechanical switches.', ['Layout' => '75%', 'Connection' => 'USB-C']],
            ['1 TB Portable SSD', 'storage', 'DEMO-SSD-01', 'demo-ssd.webp', 189900, 169900, 10, 'Compact external solid-state storage for files and backups.', ['Capacity' => '1 TB', 'Connection' => 'USB-C']],
        ] as [$name,$category,$sku,$image,$price,$sale,$stock,$summary,$specifications]) {
            $product = Product::firstOrCreate(compact('sku'), ['slug' => Str::slug($name), 'name' => $name,
                'category_id' => Category::where('slug', $category)->value('id'), 'brand_id' => $brand->id,
                'summary' => $summary, 'description' => $summary.' Sample listing for local testing.', 'specifications' => $specifications,
                'price' => $price, 'sale_price' => $sale, 'stock' => $stock, 'active' => true, 'featured' => true]);
            $product->images()->firstOrCreate(['path' => 'images/'.$image], ['alt' => $name.' illustrative sample']);
        }
    }
}
