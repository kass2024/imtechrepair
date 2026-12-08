<?php

namespace Tests\Feature;

use App\Jobs\SendStoreEmail;
use App\Models\Booking;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Role;
use App\Models\ServiceOffering;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\Orders;
use App\Services\PayfastGateway;
use App\Support\StoreSettings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private ShippingRate $pickup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Queue::fake();
        $this->withoutVite();
        $this->product = Product::create([
            'category_id' => Category::where('slug', 'laptops')->value('id'), 'name' => 'Graphite Test Laptop',
            'slug' => 'graphite-laptop', 'sku' => 'TEST-PC', 'summary' => 'A test laptop', 'description' => 'Sample test product',
            'price' => 120000, 'sale_price' => 100000, 'stock' => 3, 'active' => true, 'featured' => true, 'weight_grams' => 1200,
        ]);
        $this->pickup = ShippingRate::create(['name' => 'Collection', 'type' => 'pickup', 'active' => true]);
        app(StoreSettings::class)->save(['cod' => '1', 'owner_email' => 'owner@example.test']);
    }

    private function owner(): User
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'Super Administrator')->firstOrFail());

        return $owner;
    }

    private function checkoutData(array $changes = []): array
    {
        return array_replace([
            'checkout_token' => Str::uuid()->toString(), 'name' => 'Online Customer', 'email' => 'customer@example.test',
            'phone' => '+27123456789', 'shipping_rate_id' => $this->pickup->id, 'payment' => 'cod',
        ], $changes);
    }

    public function test_home_search_suggestions_product_and_sitemap_hide_unpublished_inventory(): void
    {
        $this->get('/')->assertOk()->assertSee('Better tech.')->assertSee($this->product->name);
        $this->get('/shop?q=Graphite&stock=1')->assertOk()->assertSee($this->product->name);
        $this->getJson('/shop/suggestions?q=Gra')->assertOk()->assertJsonFragment(['name' => $this->product->name]);
        $this->get('/shop/'.$this->product->slug)->assertOk()->assertSee('In stock')->assertSee('schema.org');
        $this->get('/sitemap.xml')->assertOk()->assertSee($this->product->slug);
        $this->product->update(['active' => false]);
        $this->get('/shop/'.$this->product->slug)->assertNotFound();
        $this->getJson('/shop/suggestions?q=Gra')->assertOk()->assertJsonMissing(['name' => $this->product->name]);
    }

    public function test_registration_login_password_reset_and_owner_permission_boundaries(): void
    {
        Notification::fake();
        $password = 'Long Passphrase for testing 123';
        $this->post('/register', ['name' => 'Shop Customer', 'email' => 'register@example.test',
            'password' => $password, 'password_confirmation' => $password, 'consent' => 1])->assertRedirect('/account');
        $account = User::where('email', 'register@example.test')->firstOrFail();
        Notification::assertSentTo($account, VerifyEmail::class);
        $this->get('/account')->assertOk();
        $account->markEmailAsVerified();
        $this->actingAs($account)->get('/owner')->assertForbidden();
        $this->post('/logout')->assertRedirect();
        $this->post('/login', ['email' => $account->email, 'password' => $password])->assertRedirect('/account');
        $this->post('/logout')->assertRedirect();
        $this->post('/forgot-password', ['email' => $account->email])->assertRedirect();
        Notification::assertSentTo($account, ResetPassword::class);
        $inventory = User::factory()->create();
        $inventory->roles()->attach(Role::where('name', 'Inventory Manager')->firstOrFail());
        $this->actingAs($inventory)->get('/owner/inventory')->assertOk();
        $this->get('/owner/orders')->assertForbidden();
    }

    public function test_contact_form_saves_enquiry_and_emails_the_support_mailbox(): void
    {
        $data = [
            'name' => 'Store Customer',
            'email' => 'customer@example.test',
            'subject' => 'Laptop charger',
            'message' => "Do you stock a 65W charger?\n<script>alert(1)</script>",
            'consent' => 1,
        ];

        $this->post(route('contact.send'), $data)
            ->assertRedirect(route('contact'))
            ->assertSessionHas('status', 'Your message has been sent.');

        $this->assertDatabaseHas('inquiries', [
            'email' => $data['email'], 'subject' => $data['subject'], 'message' => $data['message'],
        ]);
        Queue::assertPushed(SendStoreEmail::class, 2);
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->recipient === $data['email']
            && $job->subject === 'Message received');

        $job = Queue::pushed(SendStoreEmail::class)->sole(fn ($job) => $job->subject === 'New contact message');
        $job->handle(app(StoreSettings::class));
        $email = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();

        $this->assertSame('info@imtechrepair.com', $email->getTo()[0]->getAddress());
        $this->assertSame($data['email'], $email->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString($data['subject'], $email->getHtmlBody());
        $this->assertStringContainsString('Do you stock a 65W charger?', $email->getHtmlBody());
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $email->getHtmlBody());
        $this->assertStringNotContainsString($data['message'], $email->getHtmlBody());
    }

    public function test_guest_checkout_calculates_money_and_replay_creates_one_order(): void
    {
        $rate = ShippingRate::create(['name' => 'Gauteng courier', 'type' => 'delivery', 'provinces' => ['Gauteng'],
            'price' => 8000, 'per_kilogram' => 750, 'active' => true]);
        Coupon::create(['code' => 'TEST10', 'type' => 'percent', 'amount' => 1000, 'minimum' => 150000, 'max_uses' => 1]);
        app(StoreSettings::class)->save(['tax_bps' => '1500']);
        $this->post(route('cart.add', $this->product), ['quantity' => 2, 'price' => 1])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee('R2,000.00');
        $this->get('/checkout')->assertOk();
        $token = session('checkout_token');
        $data = $this->checkoutData(['checkout_token' => $token, 'coupon' => 'TEST10', 'shipping_rate_id' => $rate->id,
            'province' => 'Gauteng', 'address' => 'Example Road', 'town' => 'Pretoria', 'postcode' => '0001', 'total' => 1]);
        $this->post('/checkout/review', $data)->assertOk()->assertSee('R2,187.88');
        $confirmation = ['checkout_token' => $token, 'review_token' => session('checkout_review.reviewToken')];
        $this->post('/checkout', $confirmation)->assertRedirect();
        $order = Order::sole();
        $this->assertSame(218788, $order->total);
        $this->assertSame(20000, $order->discount);
        $this->assertSame(10250, $order->shipping);
        $this->assertSame(28538, $order->tax);
        $this->assertSame(1, $this->product->fresh()->stock);
        $this->post('/checkout', $confirmation)->assertRedirect(route('orders.show', $order->public_token));
        $this->assertDatabaseCount('orders', 1);
        $this->get(route('orders.show', $order->public_token))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('orders.invoice', $order->public_token).'?download=1')->assertOk()->assertDownload($order->reference.'.html');
        $this->get('/orders/'.$order->reference)->assertNotFound();
        Queue::assertPushed(SendStoreEmail::class);
    }

    public function test_checkout_rejects_changed_price_and_insufficient_stock(): void
    {
        $this->post(route('cart.add', $this->product), ['quantity' => 3])->assertRedirect();
        $this->get('/checkout');
        $token = session('checkout_token');
        $this->post('/checkout/review', $this->checkoutData(['checkout_token' => $token]))->assertOk();
        $this->product->update(['sale_price' => 90000]);
        $this->post('/checkout', ['checkout_token' => $token, 'review_token' => session('checkout_review.reviewToken')])->assertRedirect(route('checkout'))->assertSessionHasErrors('cart');
        $service = app(Orders::class);
        $service->place($this->checkoutData(), [$this->product->id.':0' => 3], null);
        try {
            $service->place($this->checkoutData(), [$this->product->id.':0' => 1], null);
            $this->fail('Checkout exceeded available stock.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('orders', 1);
            $this->assertSame(0, $this->product->fresh()->stock);
        }
    }

    public function test_buy_now_checks_latest_review_and_records_terms_acceptance(): void
    {
        $terms = Page::where('slug', 'terms-and-conditions')->firstOrFail();
        $terms->update(['body' => 'Approved checkout terms for this test.', 'published' => true]);
        $this->post(route('cart.add', $this->product), ['quantity' => 1, 'intent' => 'checkout'])->assertRedirect(route('checkout'));
        $this->get('/checkout')->assertOk();
        $token = session('checkout_token');
        $this->post('/checkout/review', $this->checkoutData(['checkout_token' => $token]))->assertOk()->assertSee('store terms and conditions');
        $oldReviewToken = session('checkout_review.reviewToken');
        $this->post('/checkout/review', $this->checkoutData(['checkout_token' => $token, 'name' => 'Updated Customer']))->assertOk();
        $confirmation = ['checkout_token' => $token, 'review_token' => session('checkout_review.reviewToken')];
        $this->post('/checkout', array_replace($confirmation, ['review_token' => $oldReviewToken, 'terms_accepted' => 1]))
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('cart');
        $this->post('/checkout', $confirmation)->assertRedirect(route('checkout'))->assertSessionHasErrors('terms_accepted');
        $this->assertDatabaseCount('orders', 0);
        $this->post('/checkout', $confirmation + ['terms_accepted' => 1])->assertRedirect();
        $order = Order::sole();
        $this->assertSame('Updated Customer', $order->name);
        $this->assertSame($terms->version(), $order->terms_version);
        $this->assertNotNull($order->terms_accepted_at);
        $this->assertSame(2, $this->product->fresh()->stock);
        $this->get('/cart')->assertSee('Your cart is empty');
    }

    public function test_guest_cart_merges_into_account_cart(): void
    {
        $this->post(route('cart.add', $this->product), ['quantity' => 1])->assertRedirect();
        $user = User::factory()->create();
        Cart::create(['user_id' => $user->id, 'items' => [$this->product->id.':0' => 1]]);
        $this->post('/login', ['email' => $user->email, 'password' => 'Test-only passphrase 123'])->assertRedirect();
        $this->get('/cart')->assertOk()->assertSee('R2,000.00');
        $this->assertSame([$this->product->id.':0' => 2], Cart::sole()->items);
    }

    public function test_expired_reservation_releases_stock_once_and_payment_can_be_recorded_offline(): void
    {
        app(StoreSettings::class)->save(['bank' => '1', 'bank_instructions' => 'Use the order reference.']);
        $orders = app(Orders::class);
        $order = $orders->place($this->checkoutData(['payment' => 'bank']), [$this->product->id.':0' => 1], null);
        $order->update(['reservation_expires_at' => now()->subSecond()]);
        $this->artisan('store:expire-reservations')->assertSuccessful();
        $this->artisan('store:expire-reservations')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(3, $this->product->fresh()->stock);
        $this->assertSame(1, InventoryMovement::where('reason', 'reservation_released')->count());
        $this->actingAs($this->owner())->post(route('owner.orders.payment', $order), ['reference' => 'CASH-100'])->assertRedirect();
        $this->assertSame('successful', $order->payment()->value('status'));
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->get('/owner')->assertOk();
        $this->get(route('owner.orders.edit', $order))->assertOk();
    }

    public function test_signed_payfast_notifications_require_server_verification_and_are_idempotent(): void
    {
        config(['store.payments.payfast.enabled' => true, 'store.payments.payfast.merchant_id' => '10001234',
            'store.payments.payfast.merchant_key' => 'mock-key', 'store.payments.payfast.passphrase' => 'mock-passphrase']);
        $this->partialMock(PayfastGateway::class, fn ($mock) => $mock->shouldReceive('trustedSource')->andReturn(true));
        $order = app(Orders::class)->place($this->checkoutData(['payment' => 'payfast']), [$this->product->id.':0' => 1], null);
        $this->get(route('orders.pay', $order->public_token))->assertOk()->assertSee('sandbox.payfast.co.za');
        $this->get(route('orders.show', $order->public_token).'?payment_status=COMPLETE')->assertOk();
        $fields = ['m_payment_id' => $order->reference, 'pf_payment_id' => '54321', 'payment_status' => 'COMPLETE',
            'amount_gross' => '1000.00', 'merchant_id' => '10001234'];
        $body = http_build_query($fields);
        $send = fn ($signature) => $this->call('POST', '/payments/payfast/notify', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], $body.'&signature='.$signature);
        $send('invalid')->assertForbidden();
        $signature = md5($body.'&passphrase=mock-passphrase');
        Http::fake(['sandbox.payfast.co.za/*' => Http::sequence()->push('INVALID')->push('VALID')->push('VALID')]);
        $send($signature)->assertStatus(503);
        $this->assertSame('pending', $order->payment()->value('status'));

        $send($signature)->assertOk();
        $send($signature)->assertOk();
        $this->assertSame('successful', $order->payment()->value('status'));
        $this->assertSame('payment_confirmed', $order->fresh()->status);
        $this->assertDatabaseCount('payment_webhook_events', 1);
        $this->assertSame(1, $order->history()->where('status', 'payment_confirmed')->count());
    }

    public function test_enquiry_catalog_uses_product_whatsapp_and_requires_a_price_for_checkout(): void
    {
        foreach (array_keys(config('starter-catalog')) as $category) {
            $this->assertTrue(Product::live()->whereHas('category', fn ($query) => $query->where('slug', $category))->exists(), $category);
        }

        $product = Product::where('slug', 'dell-small-pin-laptop-charger')->sole();
        $this->assertSame(34900, $product->price);
        $product->update(['price' => null, 'stock' => 2]);
        $url = route('products.show', $product);
        $message = 'Hi, I am interested in '.$product->name.' ('.$product->sku.'). Could you confirm availability and the price in ZAR?';
        $whatsapp = 'https://wa.me/27659562513?text='.rawurlencode($message);

        $this->get('/shop?category=chargers&q=small-pin')->assertOk()->assertSee($product->name)->assertSee($whatsapp);
        $this->get('/shop?stock=1&q=Dell')->assertOk()->assertDontSee($product->name);
        $this->get('/shop?max=1000&q=Dell')->assertOk()->assertDontSee($product->name);
        $this->get($url)->assertOk()
            ->assertSee('Price on request')
            ->assertSee('ZAR')
            ->assertSee($whatsapp)
            ->assertDontSee('Add to cart')
            ->assertDontSee('"offers":', false);
        $this->from($url)->post(route('cart.add', $product), ['quantity' => 1])->assertSessionHasErrors('cart');

        $this->actingAs($this->owner())->patch(route('owner.products.update', $product->id), [
            ...$product->only('name', 'slug', 'sku', 'summary', 'description', 'category_id', 'low_stock'),
            'price' => '349.95', 'active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->seed(\Database\Seeders\StarterCatalogSeeder::class);
        $this->assertSame(34995, $product->fresh()->price);
        $this->assertSame(2, $product->fresh()->stock);
        $this->get($url)->assertOk()->assertSee('R349.95')->assertSee('Add to cart')->assertSee($whatsapp);
        $this->post(route('cart.add', $product), ['quantity' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/cart')->assertOk()->assertSee($product->name)->assertSee('R349.95');
    }

    public function test_footer_shows_empty_social_profiles_until_the_owner_adds_a_url(): void
    {
        $footer = $this->get('/')->assertOk()
            ->assertSee('Follow IMTECHREPAIR')
            ->assertSee('Profile links coming soon.')
            ->assertSee('Instagram')
            ->assertSee('TikTok')
            ->assertDontSee('href=""', false);
        foreach (config('storefront.social_profiles') as [$label, $icon]) {
            $path = 'images/social/'.$icon.'.svg';
            $this->assertFileExists(public_path($path), $label);
            $footer->assertSee($path);
        }

        $owner = $this->owner();
        $this->actingAs($owner)->get(route('owner.settings'))->assertOk()->assertSee('Facebook profile URL');
        $settings = app(StoreSettings::class)->all();
        $request = collect($settings)->only([
            'name', 'currency', 'symbol', 'tax_bps', 'callout_terms', 'primary', 'secondary', 'accent', 'promotion',
        ])->all() + ['callout_fee' => '450.00'];
        $this->patch(route('owner.settings.update'), $request + ['social_facebook' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('social_facebook');
        $this->patch(route('owner.settings.update'), $request + ['social_facebook' => 'https://www.facebook.com/example'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/')->assertOk()->assertSee('href="https://www.facebook.com/example"', false);
        $this->patch(route('owner.settings.update'), $request + ['social_facebook' => ''])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/')->assertOk()->assertDontSee('href="https://www.facebook.com/example"', false);
    }

    public function test_starter_products_have_photos_and_empty_galleries_use_a_category_illustration(): void
    {
        $products = Product::query()->where('sku', 'like', 'CAT-%')->with('images')->get();
        $this->assertCount(122, $products);
        foreach ($products as $product) {
            $this->assertNotNull($product->picture, $product->name);
            $this->assertFileExists(public_path($product->picture));
        }

        $product = $products->firstWhere('slug', 'replacement-laptop-keyboard');
        $this->get(route('products.show', $product))->assertOk()->assertSee('images/catalog/replacement-laptop-keyboard.webp');
        $product->images()->delete();
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('images/catalog/graphics-card.webp')
            ->assertSee('Category illustration');
        $this->assertFalse($product->images()->exists());
    }

    public function test_storefront_shows_accessories_repairs_and_map_using_the_configured_address(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('im-tech-repair-logo.webp')
            ->assertSee('Gaming laptop chargers')
            ->assertSee('USB-C chargers')
            ->assertSee('Dell and HP big- and small-pin chargers, plus Acer, Lenovo and ASUS chargers.')
            ->assertSee('HDMI and VGA cables')
            ->assertSee('External hard drives')
            ->assertSee('External drive enclosures')
            ->assertSee('129 Longmarket Street, Cape Town City Centre, Cape Town')
            ->assertSee('tel:+27659562513')
            ->assertSee('<iframe class="footer-map"', false)
            ->assertSee('https://www.google.com/maps?q=-33.92432%2C18.42158')
            ->assertSee('Get directions');

        $this->get('/services')->assertOk()
            ->assertSee('Liquid damage repair')
            ->assertSee('Power reset')
            ->assertSee('BIOS upgrade')
            ->assertSee('BIOS password reset')
            ->assertSee(route('bookings.create', ['service' => 'bios-password-reset']))
            ->assertSee('bios-password.webp');

        app(StoreSettings::class)->save(['address' => '20 Example Road, Cape Town']);
        $this->get('/')->assertOk()
            ->assertSee('https://www.google.com/maps?q=20%20Example%20Road%2C%20Cape%20Town')
            ->assertSee('destination=20%20Example%20Road%2C%20Cape%20Town');
    }

    public function test_workshop_repair_is_bookable_without_an_address_or_callout_fee(): void
    {
        $service = ServiceOffering::where('slug', 'liquid-damage-repair')->firstOrFail();
        $this->get('/book-support?service=liquid-damage-repair')->assertOk()
            ->assertSee('value="workshop" selected', false)
            ->assertSee('Workshop drop-off at');

        $request = [
            'service_offering_id' => $service->id,
            'name' => 'Customer',
            'email' => 'repair@example.test',
            'phone' => '+27123456789',
            'mode' => 'workshop',
            'issue' => 'A drink spilled near the keyboard.',
            'consent' => 1,
        ];
        $this->post('/book-support', array_replace($request, ['mode' => 'remote']))->assertSessionHasErrors('mode');
        $receipt = $this->post('/book-support', $request);
        $booking = Booking::sole();

        $receipt->assertRedirect(route('bookings.show', $booking->public_token));
        $this->assertSame('workshop', $booking->mode);
        $this->assertSame(0, $booking->callout_fee);
        $this->assertNull($booking->address);
        $this->get(route('bookings.show', $booking->public_token))->assertOk()->assertSee('In-store workshop repair');
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->recipient === 'owner@example.test');
    }

    public function test_booking_snapshots_callout_controls_photo_and_sends_owner_alert(): void
    {
        Storage::fake('local');
        $service = ServiceOffering::where('slug', 'on-site-technician-visit')->firstOrFail();
        $data = ['service_offering_id' => $service->id, 'name' => 'Customer', 'email' => 'request@example.test', 'phone' => '+27123456789',
            'mode' => 'onsite', 'issue' => 'Device will not start at all.', 'consent' => 1];
        $this->post('/book-support', $data)->assertSessionHasErrors(['address', 'preferred_at']);
        $data += ['address' => 'Test office, Cape Town', 'preferred_at' => now(config('store.timezone'))->addDay()->format('Y-m-d\TH:i'),
            'callout_fee' => 1, 'photo' => UploadedFile::fake()->image('example.png')];
        $this->post('/book-support', $data)->assertRedirect();
        $booking = Booking::sole();
        $this->assertSame(45000, $booking->callout_fee);
        Storage::disk('local')->assertExists($booking->attachment);
        $this->get(route('bookings.show', $booking->public_token))->assertOk()->assertSee('R450.00');
        $this->get(route('owner.bookings.photo', $booking))->assertRedirect(route('owner.login'));
        $this->actingAs($this->owner())->get(route('owner.bookings.edit', $booking))->assertOk();
        $this->get(route('owner.bookings.photo', $booking))->assertOk()->assertDownload($booking->reference.'.webp');
        $this->patch(route('owner.bookings.update', $booking), ['status' => 'confirmed', 'confirmed_at' => $data['preferred_at']])->assertRedirect();
        $this->assertSame('confirmed', $booking->fresh()->status);
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->recipient === 'owner@example.test');
    }

    public function test_owner_can_edit_starter_price_and_manage_a_shared_product_photo(): void
    {
        Storage::fake('public');
        $product = Product::where('slug', 'hdmi-display-cable')->sole();
        $other = Product::where('slug', 'vga-monitor-cable')->sole();
        $original = $product->images()->sole();
        $this->assertSame($original->path, $other->picture);

        $this->get(route('products.show', $product))->assertOk()->assertSee('R99.00');
        $this->actingAs($this->owner())->get(route('owner.products.edit', $product->id))
            ->assertOk()->assertSee('Regular price (ZAR)')->assertSee('Remove image');

        $fields = $product->only('name', 'slug', 'sku', 'category_id', 'summary', 'description', 'low_stock');
        $this->patch(route('owner.products.update', $product->id), $fields + [
            'price' => '129.95', 'active' => 1, 'photos' => [UploadedFile::fake()->image('new-cable.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $newImage = $product->images()->where('id', '!=', $original->id)->sole();
        $this->patch(route('owner.products.images.cover', [$other->id, $newImage]))->assertNotFound();
        $this->patch(route('owner.products.images.cover', [$product->id, $newImage]))->assertRedirect();
        $this->assertSame($newImage->path, $product->fresh()->picture);

        $this->delete(route('owner.products.images.delete', [$product->id, $original]))->assertRedirect();
        $this->assertModelMissing($original);
        $this->assertSame($original->path, $other->fresh()->picture);
        $this->assertFileExists(public_path($original->path));
        $this->get(route('products.show', $product))->assertOk()->assertSee('R129.95')->assertSee($newImage->path);
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_initial_price_migration_fills_missing_prices_and_preserves_owner_prices(): void
    {
        $hdmi = Product::where('slug', 'hdmi-display-cable')->sole();
        $vga = Product::where('slug', 'vga-monitor-cable')->sole();
        $hdmi->update(['price' => null]);
        $vga->update(['price' => 20950]);
        $this->product->update(['price' => null]);

        $migration = require database_path('migrations/2026_01_01_000600_price_the_starter_catalog.php');
        $migration->up();

        $this->assertSame(9900, $hdmi->fresh()->price);
        $this->assertSame(20950, $vga->fresh()->price);
        $this->assertNull($this->product->fresh()->price);
        $this->assertSame(0, $hdmi->fresh()->stock);
    }

    public function test_product_image_validation_stock_adjustment_returns_and_refund_limits(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());
        $category = $this->product->category_id;
        $input = ['name' => 'Created Product', 'category_id' => $category, 'summary' => 'A description', 'description' => 'Long description',
            'sku' => 'NEW-PROD', 'price' => '10.00', 'low_stock' => 1, 'stock' => 2, 'active' => 1];
        $this->post(route('owner.products.store'), $input + ['photos' => [UploadedFile::fake()->create('bad.php', 2, 'text/plain')]])->assertSessionHasErrors('photos.0');
        $this->post(route('owner.products.store'), $input + ['photos' => [UploadedFile::fake()->image('good.jpg')]])->assertRedirect();
        $product = Product::where('sku', 'NEW-PROD')->firstOrFail();
        Storage::disk('public')->assertExists(substr($product->images()->firstOrFail()->path, 8));
        $this->get(route('owner.products.edit', $product->id))->assertOk();
        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name);
        $this->post(route('owner.inventory.adjust', $product->id), ['quantity' => -3, 'reason' => 'stock_out'])->assertSessionHasErrors('quantity');
        $this->post(route('owner.inventory.adjust', $product->id), ['quantity' => 3, 'reason' => 'stock_in'])->assertRedirect();
        $this->assertSame(5, $product->fresh()->stock);
        $order = app(Orders::class)->place($this->checkoutData(), [$product->id.':0' => 1], null);
        $this->post(route('owner.orders.payment', $order), ['reference' => 'PAID-TEST'])->assertRedirect();
        foreach (['processing', 'packed', 'ready_for_collection', 'delivered'] as $status) {
            $this->patch(route('owner.orders.update', $order), compact('status'))->assertRedirect();
        }
        $this->post(route('orders.return', $order->public_token), ['reason' => 'The item was unsuitable.'])->assertRedirect();
        $this->assertDatabaseCount('return_requests', 1);
        $this->post(route('owner.orders.refund', $order), ['amount' => '10.01', 'reference' => 'REF-TEST', 'reason' => 'Returned'])->assertSessionHasErrors('amount');
        $this->post(route('owner.orders.refund', $order), ['amount' => '10.00', 'reference' => 'REF-TEST', 'reason' => 'Returned'])->assertRedirect();
        $this->assertSame('refunded', $order->payment()->value('status'));
    }

    public function test_owner_mfa_enrollment_and_administrative_resources(): void
    {
        config(['store.require_staff_mfa' => true]);
        $owner = $this->owner();
        $password = 'Test-only passphrase 123';
        $this->actingAs($owner)->get(route('owner.dashboard'))->assertRedirect(route('account.security'));
        $this->post(route('account.security.change', 'enable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post(route('account.security.change', 'enable'), ['password' => $password])->assertRedirect();
        $this->get(route('account.security'))->assertOk()->assertSee('Authenticator setup QR code');
        $secret = decrypt($owner->fresh()->two_factor_secret);
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post(route('account.security.change', 'confirm'), ['password' => $password, 'code' => $code])->assertRedirect();
        $this->assertNotNull($owner->fresh()->two_factor_confirmed_at);
        $this->get(route('owner.dashboard'))->assertOk();
        $this->get(route('owner.settings'))->assertOk();
        $this->get(route('owner.resource', 'shipping'))->assertOk();
        $this->post(route('owner.resource.save', 'shipping'), ['name' => 'Owner pickup', 'type' => 'pickup', 'price' => '0.00', 'active' => 1])->assertRedirect();
        $this->assertDatabaseHas('shipping_rates', ['name' => 'Owner pickup', 'active' => true]);
        $this->get(route('owner.reports.export'))->assertOk()->assertDownload('imtechrepair-orders.csv');
    }
}
