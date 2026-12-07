<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedBigInteger('price')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('products')->whereNull('price')->update(['price' => 0, 'active' => false]);

        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedBigInteger('price')->change();
        });
    }
};
