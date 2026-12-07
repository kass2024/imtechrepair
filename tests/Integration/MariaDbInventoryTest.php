<?php

namespace Tests\Integration;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingRate;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MariaDbInventoryTest extends TestCase
{
    public function test_parallel_checkouts_compete_for_the_last_unit(): void
    {
        if (getenv('RUN_MYSQL_RACE') !== '1') {
            $this->markTestSkipped('Set RUN_MYSQL_RACE=1 with a disposable MariaDB test database.');
        }
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertStringEndsWith('_qa', config('database.connections.mysql.database'));
        $this->artisan('migrate:fresh', ['--seed' => true])->assertSuccessful();
        app(StoreSettings::class)->save(['cod' => '1']);
        ShippingRate::create(['name' => 'QA Collection', 'type' => 'pickup', 'active' => true]);
        $product = Product::create(['category_id' => Category::firstOrFail()->id, 'name' => 'Concurrency product',
            'slug' => 'concurrency-product', 'sku' => 'QA-RACE', 'summary' => 'Concurrency only', 'description' => 'Test',
            'price' => 12345, 'stock' => 1, 'active' => true]);

        $workers = [];
        $results = [];
        DB::beginTransaction();
        try {
            Product::lockForUpdate()->findOrFail($product->id);
            for ($i = 0; $i < 2; $i++) {
                $child = proc_open([PHP_BINARY, base_path('tests/Fixtures/checkout-worker.php'), (string) $product->id],
                    [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($child);
                $workers[] = [$child, $pipes];
            }
            foreach ($workers as [, $pipes]) {
                $this->assertSame('ready', trim(fgets($pipes[1]) ?: ''));
            }
            DB::commit();
            foreach ($workers as $index => [$child, $pipes]) {
                $results[] = trim(stream_get_contents($pipes[1]));
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                unset($workers[$index]);
                $this->assertSame(0, proc_close($child), $error);
            }
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($workers as [$child, $pipes]) {
                proc_terminate($child);
                foreach ($pipes as $pipe) {
                    fclose($pipe);
                }
                proc_close($child);
            }
        }

        sort($results);
        $this->assertSame(['ordered', 'out of stock'], $results);
        $this->assertSame(1, Order::count());
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, InventoryMovement::where('reason', 'order_reserved')->count());
    }
}
