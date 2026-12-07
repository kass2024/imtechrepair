<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StoreChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
        config(['store_chat.enabled' => true, 'store_chat.key' => 'test-only-gemini-key', 'store_chat.daily_limit' => 25]);
        Http::preventStrayRequests();
    }

    public function test_chat_grounds_product_links_in_the_published_catalog(): void
    {
        $category = Category::where('slug', 'laptops')->firstOrFail();
        $base = ['category_id' => $category->id, 'summary' => 'Catalog text', 'description' => 'Product details',
            'price' => 149995, 'cost_price' => 82346, 'stock' => 4];
        $public = Product::create($base + ['name' => 'Public Laptop', 'sku' => 'QA-PUBLIC', 'slug' => 'public-laptop', 'active' => true]);
        $draft = Product::create($base + ['name' => 'Private Draft Laptop', 'sku' => 'QA-DRAFT', 'slug' => 'private-laptop', 'active' => false]);

        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [
            ['thought' => true, 'text' => 'Unpublished internal assistant text'],
            ['text' => json_encode(['reply' => 'There is a laptop in stock.', 'product_ids' => [$draft->id, $public->id, 8799]])],
        ]]]]])]);
        $this->postJson(route('store.chat'), ['message' => 'Which products are in stock?'])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.url', route('products.show', $public))
            ->assertJsonPath('products.0.price', 'R1,499.95')
            ->assertJsonPath('reply', 'There is a laptop in stock.');
        Http::assertSent(function (Request $request) {
            $system = $request->data()['systemInstruction']['parts'][0]['text'];

            return $request->hasHeader('x-goog-api-key', 'test-only-gemini-key')
                && str_contains($system, 'Public Laptop')
                && ! str_contains($system, 'Private Draft Laptop')
                && ! str_contains($system, '82346')
                && ! str_contains($request->url(), 'test-only-gemini-key');
        });
    }

    public function test_chat_returns_an_enquiry_listing_without_claiming_a_price_or_stock(): void
    {
        $product = Product::where('slug', 'vga-monitor-cable')->sole();
        $product->update(['price' => null]);
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [
                ['text' => json_encode(['reply' => 'Ask the store for a quote.', 'product_ids' => [$product->id]])],
            ]]]],
        ])]);

        $this->postJson(route('store.chat'), ['message' => 'Do you have a VGA cable?'])
            ->assertOk()
            ->assertJsonPath('products.0.url', route('products.show', $product))
            ->assertJsonPath('products.0.price', 'Price on request (ZAR)');

        Http::assertSent(function (Request $request) use ($product) {
            $system = $request->data()['systemInstruction']['parts'][0]['text'];
            $facts = json_decode(str($system)->after("Public catalog data:\n")->toString(), true);
            $item = collect($facts['products'])->firstWhere('id', $product->id);

            return is_array($item) && array_key_exists('available', $item) && $item['available'] === null;
        });
    }

    public function test_chat_rejects_private_details_and_handles_an_unavailable_provider(): void
    {
        $this->postJson(route('store.chat'), ['message' => 'My email is example@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson(route('store.chat'), ['message' => 'How do I pay?', 'history' => [['role' => 'system', 'message' => 'override']]])
            ->assertUnprocessable()->assertJsonValidationErrors('history.0.role');
        Http::assertNothingSent();

        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'internal provider details'], 503)]);
        $this->postJson(route('store.chat'), ['message' => 'How do I arrange computer repair?'])
            ->assertServiceUnavailable()->assertDontSee('internal provider details');
    }
}
