<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StarterCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');

        $prices = require __DIR__.'/data/initial-retail-prices.php';
        $newPhotos = array_fill_keys(require __DIR__.'/data/starter-photo-additions.php', true);

        DB::transaction(function () use ($categories, $prices, $newPhotos): void {
            foreach (config('starter-catalog') as $category => $group) {
                $categoryId = $categories->get($category);

                if (! $categoryId) {
                    throw new \RuntimeException("Missing starter catalog category: {$category}");
                }

                foreach ($group['products'] as $item) {
                    [$name, $summary] = $item;
                    $slug = Str::slug($name);
                    $sku = 'CAT-'.Str::upper($slug);

                    if (Product::where('slug', $slug)->orWhere('sku', $sku)->exists()) {
                        continue;
                    }

                    $product = Product::create([
                        'category_id' => $categoryId,
                        'name' => $name,
                        'slug' => $slug,
                        'sku' => $sku,
                        'summary' => $summary,
                        'description' => $summary,
                        'price' => isset($prices[$slug]) ? $prices[$slug] * 100 : null,
                        'stock' => 0,
                        'active' => true,
                    ]);
                    $image = isset($newPhotos[$slug]) ? 'catalog/'.$slug : ($item[2] ?? $group['image'] ?? null);

                    if ($image) {
                        $product->images()->create([
                            'path' => 'images/'.$image.'.webp',
                            'alt' => 'Illustrative photo for '.$name,
                        ]);
                    }
                }
            }
        });
    }
};
