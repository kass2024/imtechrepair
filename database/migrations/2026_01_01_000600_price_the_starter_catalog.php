<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $prices = require database_path('seeders/data/initial-retail-prices.php');

        DB::transaction(function () use ($prices): void {
            foreach ($prices as $slug => $rand) {
                DB::table('products')->where('slug', $slug)->where('sku', 'CAT-'.Str::upper($slug))
                    ->whereNull('price')->update(['price' => $rand * 100]);
            }
        });
    }

    public function down(): void
    {
        // Selling prices may have been edited or used in orders after this migration.
        // Preserve the current prices when rolling back.
    }
};
