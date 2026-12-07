<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $slugs = require database_path('seeders/data/starter-photo-additions.php');

        DB::transaction(function () use ($slugs): void {
            foreach ($slugs as $slug) {
                $path = "images/catalog/{$slug}.webp";
                if (! is_file(public_path($path))) {
                    throw new RuntimeException("Missing starter product photo: {$path}");
                }

                $product = DB::table('products')->where('slug', $slug)->where('sku', 'CAT-'.Str::upper($slug))->lockForUpdate()->first();
                if ($product && ! DB::table('product_images')->where('product_id', $product->id)->exists()) {
                    DB::table('product_images')->insert([
                        'product_id' => $product->id,
                        'path' => $path,
                        'alt' => 'Illustrative photo for '.$product->name,
                        'position' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Product galleries can be edited by the owner after this migration.
    }
};
