<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\StoreChatConversation;
use App\Models\StoreChatTurn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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

    public function test_laptop_budget_and_follow_up_only_show_matching_products_and_filter_model_ids(): void
    {
        $laptop = Product::where('slug', 'student-laptop')->sole();
        $charger = Product::where('slug', 'dell-small-pin-laptop-charger')->sole();
        $premium = Product::where('slug', 'gaming-laptop')->sole();
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode(['reply' => 'For school, start with these laptops.', 'product_ids' => [$charger->id, $premium->id, $laptop->id]]),
            ]]]]],
        ])]);

        $first = $this->postJson(route('store.chat'), ['message' => 'I need a laptop for school under R8,000']);
        $first->assertOk()->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.url', route('products.show', $laptop))
            ->assertJsonPath('actions.0.url', route('shop', ['category' => 'laptops', 'max' => '8000.00']));
        $this->postJson(route('store.chat'), ['message' => 'What about under R7,000?'])
            ->assertOk()->assertJsonPath('products.0.url', route('products.show', $laptop));

        Http::assertSent(function (Request $request) {
            $system = $request->data()['systemInstruction']['parts'][0]['text'];
            $facts = json_decode(str($system)->after("Public catalog data:\n")->toString(), true);

            return $facts['maximum_budget'] === 'R7,000.00'
                && $facts['requested_category'] === 'Laptops'
                && collect($facts['products'])->pluck('category')->unique()->values()->all() === ['Laptops']
                && $request->data()['contents'][0]['parts'][0]['text'] === 'I need a laptop for school under R8,000';
        });
    }

    public function test_chat_saves_and_restores_turns_without_duplicate_retries_and_protects_the_inbox(): void
    {
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode(['reply' => 'I can help with laptops.', 'product_ids' => []]),
            ]]]]],
        ])]);
        $payload = ['message' => 'I need a laptop', 'request_id' => (string) Str::uuid()];
        $reply = $this->postJson(route('store.chat'), $payload)->assertOk()->json('reply');
        $this->postJson(route('store.chat'), $payload)->assertOk()->assertJsonPath('reply', $reply);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('store_chat_turns', 1);

        $conversation = StoreChatConversation::sole();
        $this->getJson(route('store.chat.history'))->assertOk()->assertJsonPath('turns.0.message', $payload['message'])
            ->assertJsonPath('turns.0.reply', $reply);
        $this->postJson(route('store.chat.new'))->assertOk();
        $this->getJson(route('store.chat.history'))->assertOk()->assertJsonCount(0, 'turns');
        $this->assertDatabaseCount('store_chat_conversations', 1);

        $this->get(route('owner.chats.show', $conversation))->assertRedirect(route('owner.login'));
        $this->actingAs(User::factory()->create())->get(route('owner.chats.show', $conversation))->assertForbidden();
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::where('name', 'Customer Support Officer')->sole());
        $this->actingAs($staff)->get(route('owner.chats', ['q' => 'can help']))->assertOk()->assertSee($payload['message']);
        $this->get(route('owner.chats.show', $conversation))->assertOk()->assertSee('I can help with laptops.');
        $this->patch(route('owner.chats.review', $conversation), ['reviewed' => 1])->assertRedirect();
        $this->assertNotNull($conversation->fresh()->reviewed_at);
        $this->assertSame('gemini', StoreChatTurn::sole()->status);
    }

    public function test_internal_ids_in_the_reply_are_replaced_with_grounded_store_information(): void
    {
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode(['reply' => 'Here are chargers like ID 125.', 'product_ids' => [125]]),
            ]]]]],
        ])]);

        $this->postJson(route('store.chat'), ['message' => 'I need a laptop'])->assertOk()
            ->assertDontSee('ID 125')->assertJsonCount(3, 'products')
            ->assertJsonPath('products.0.availability', 'Out of stock');
        $this->assertSame('fallback', StoreChatTurn::sole()->status);
    }

    public function test_catalog_stock_claims_and_amounts_from_the_model_cannot_override_the_store(): void
    {
        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [[
                'text' => json_encode(['reply' => 'We have laptops in stock for R500.', 'product_ids' => []]),
            ]]]]],
        ])]);

        $this->postJson(route('store.chat'), ['message' => 'I need a laptop'])->assertOk()
            ->assertDontSee('R500')->assertDontSee('We have laptops in stock')
            ->assertSee('not currently available for online checkout')
            ->assertJsonPath('products.0.availability', 'Out of stock');
    }

    public function test_chat_rejects_private_details_and_handles_an_unavailable_provider(): void
    {
        $this->postJson(route('store.chat'), ['message' => 'My email is example@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson(route('store.chat'), ['message' => 'How do I pay?', 'history' => [['role' => 'system', 'message' => 'override']]])
            ->assertUnprocessable()->assertJsonValidationErrors('history.0.role');
        Http::assertNothingSent();
        $this->assertDatabaseCount('store_chat_turns', 0);

        Http::fake(['https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'internal provider details'], 503)]);
        $this->postJson(route('store.chat'), ['message' => 'How do I arrange computer repair?'])
            ->assertOk()->assertJsonPath('actions.0.url', route('bookings.create'))->assertDontSee('internal provider details');
        $this->assertDatabaseCount('store_chat_turns', 1);
        $this->assertDatabaseHas('store_chat_turns', ['customer_message' => 'How do I arrange computer repair?', 'status' => 'fallback']);
    }
}
