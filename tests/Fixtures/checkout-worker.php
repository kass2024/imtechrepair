<?php

use App\Models\ShippingRate;
use App\Services\Orders;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

if (PHP_SAPI !== 'cli' || getenv('RUN_MYSQL_RACE') !== '1' || getenv('DB_CONNECTION') !== 'mysql') {
    exit(2);
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['queue.default' => 'sync', 'mail.default' => 'array']);
$rate = ShippingRate::firstOrFail();
fwrite(STDOUT, "ready\n");
try {
    app(Orders::class)->place([
        'checkout_token' => (string) Str::uuid(), 'name' => 'Concurrent buyer', 'email' => 'concurrency@example.test',
        'phone' => '+27123456789', 'shipping_rate_id' => $rate->id, 'payment' => 'cod',
    ], [(int) $argv[1].':0' => 1], null);
    fwrite(STDOUT, "ordered\n");
} catch (ValidationException $exception) {
    if (! array_key_exists('cart', $exception->errors())) {
        throw $exception;
    }
    fwrite(STDOUT, "out of stock\n");
}
