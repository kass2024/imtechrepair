<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\ServiceOffering;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\PayfastGateway;
use App\Services\PaymentMethods;
use App\Services\StoreChat;
use App\Support\Images;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerSettingsController
{
    private const RESOURCES = [
        'categories' => [Category::class, 'products', 'Categories', 'name'],
        'brands' => [Brand::class, 'products', 'Brands', 'name'],
        'services' => [ServiceOffering::class, 'content', 'Support services', 'name'],
        'banners' => [Banner::class, 'content', 'Homepage banners', 'title'],
        'pages' => [Page::class, 'content', 'Pages and policies', 'title'],
        'shipping' => [ShippingRate::class, 'shipping', 'Delivery and collection', 'name'],
        'coupons' => [Coupon::class, 'promotions', 'Discount codes', 'code'],
    ];

    private function definition(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        $definition = self::RESOURCES[$resource];
        Gate::authorize($definition[1]);

        return $definition;
    }

    public function resource(string $resource)
    {
        [$model, , $title, $label] = $this->definition($resource);
        $records = $model::latest('id')->paginate(20);

        return view('owner.resource', compact('records', 'title', 'resource', 'label'));
    }

    public function resourceEdit(string $resource, int $id)
    {
        [$model, , $title, $label] = $this->definition($resource);
        $record = $model::findOrFail($id);

        return view('owner.resource', compact('record', 'title', 'resource', 'label'));
    }

    public function resourceSave(Request $request, string $resource, ?int $id = null)
    {
        [$model] = $this->definition($resource);
        $record = $id ? $model::findOrFail($id) : new $model;
        $name = 'required|string|max:150';
        $slug = ['required', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'max:100', Rule::unique($record->getTable())->ignore($id)];
        $icon = ['nullable', Rule::in(['laptop', 'monitor', 'headphones', 'hard-drive', 'router', 'cable', 'cpu', 'printer', 'wrench', 'map-pin', 'phone', 'download', 'settings', 'keyboard', 'mouse'])];
        $amount = 'regex:'.OwnerCatalogController::AMOUNT;
        $data = $request->validate(match ($resource) {
            'categories' => ['name' => $name, 'slug' => $slug, 'icon' => $icon,
                'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$id])]],
            'brands' => ['name' => $name, 'slug' => $slug],
            'services' => ['name' => $name, 'slug' => $slug, 'icon' => $icon, 'description' => 'required|string|max:3000',
                'remote' => 'nullable|boolean', 'onsite' => 'nullable|boolean', 'workshop' => 'nullable|boolean', 'active' => 'nullable|boolean'],
            'banners' => ['title' => $name, 'description' => 'nullable|string|max:250', 'destination' => 'required|in:shop,services,bookings.create',
                'position' => 'required|integer|between:0,5000', 'active' => 'nullable|boolean', 'photo' => ['nullable', ...Images::RULES]],
            'pages' => ['title' => $name, 'slug' => $slug, 'body' => 'required|string|max:30000', 'published' => 'nullable|boolean'],
            'shipping' => ['name' => $name, 'type' => 'required|in:delivery,pickup', 'provinces' => 'nullable|array',
                'provinces.*' => [Rule::in(config('store.provinces'))], 'price' => ['required', $amount],
                'per_kilogram' => ['nullable', $amount], 'free_from' => ['nullable', $amount], 'active' => 'nullable|boolean'],
            'coupons' => ['code' => ['required', 'regex:/\A[A-Z0-9-]{2,40}\z/', Rule::unique('coupons')->ignore($id)],
                'type' => 'required|in:fixed,percent', 'amount' => ['required', $amount], 'minimum' => ['nullable', $amount],
                'max_uses' => 'nullable|integer|min:1|max:1000000', 'expires_at' => 'nullable|date_format:Y-m-d', 'active' => 'nullable|boolean'],
        });
        foreach (['active', 'remote', 'onsite', 'workshop', 'published'] as $option) {
            if (in_array($option, match ($resource) {
                'services' => ['active', 'remote', 'onsite', 'workshop'], 'pages' => ['published'],
                'banners','shipping','coupons' => ['active'], default => [],
            }, true)) {
                $data[$option] = $request->boolean($option);
            }
        }
        if (in_array($resource, ['categories', 'services'], true)) {
            $data['icon'] ??= $resource === 'categories' ? 'cpu' : 'wrench';
        }
        if ($resource === 'categories' && ! empty($data['parent_id']) && $record->exists && $record->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'A category with subcategories must stay at the top level.']);
        }
        if ($resource === 'services' && ! $data['remote'] && ! $data['onsite'] && ! $data['workshop']) {
            throw ValidationException::withMessages(['mode' => 'Choose at least one assistance mode.']);
        }
        if ($resource === 'shipping') {
            $data['price'] = Money::minor($data['price']);
            $data['per_kilogram'] = Money::minor($data['per_kilogram'] ?? '0');
            $data['free_from'] = isset($data['free_from']) ? Money::minor($data['free_from']) : null;
            $data['provinces'] ??= [];
        }
        if ($resource === 'coupons') {
            $data['amount'] = Money::minor($data['amount']);
            $data['minimum'] = Money::minor($data['minimum'] ?? '0');
            if ($data['amount'] === 0 || ($data['type'] === 'percent' && $data['amount'] > 10000)) {
                throw ValidationException::withMessages(['amount' => 'Enter a positive discount. A percentage must be at most 100.']);
            }
            $data['expires_at'] = ! empty($data['expires_at'])
                ? Carbon::parse($data['expires_at'], config('store.timezone'))->endOfDay()->utc() : null;
        }
        $this->saveWithImage($request, $data, $record->image, 'banners', 'image', function (array $data) use ($request, $record, $resource) {
            $record->fill(collect($data)->except('photo')->all())->save();
            $this->writeAudit($request, $resource.'.saved', $resource, $record->id);
        });

        return redirect()->route('owner.resource', $resource)->with('status', 'Changes saved.');
    }

    public function settings(StoreSettings $store, PayfastGateway $gateway, PaymentMethods $payments, StoreChat $chat)
    {
        $payfast = $gateway->enabled();
        $mailConfigured = filled(config('mail.from.address')) && match (config('mail.default')) {
            'smtp' => filled(config('mail.mailers.smtp.host')),
            'sendmail' => filled(config('mail.mailers.sendmail.path')) && function_exists('proc_open'),
            default => false,
        };
        $checks = [
            ['Published products in stock', Product::live()->inStock()->exists(), route('owner.products')],
            ['Active delivery or collection method', ShippingRate::where('active', true)->exists(), route('owner.resource', 'shipping')],
            ['Checkout payment method', $payments->available() !== [], null],
            ['Live Payfast configured', $payfast && ! config('store.payments.payfast.sandbox'), null],
            ['Approved terms and privacy policy published', Page::where('published', true)
                ->whereIn('slug', ['terms-and-conditions', 'privacy-policy'])->count() === 2, route('owner.resource', 'pages')],
            ['Customer and owner email addresses', filled($store->get('email')) && filled($store->get('owner_email')), null],
            ['Email sender and delivery transport configured', $mailConfigured, null],
            ['Gemini chat configured', $chat->enabled(), null],
        ];

        return view('owner.settings', ['settings' => $store->all(), 'payfast' => $payfast, 'checks' => $checks]);
    }

    public function saveSettings(Request $request, StoreSettings $settings)
    {
        $socialRules = array_fill_keys(array_keys(config('storefront.social_profiles')), ['nullable', 'url:https', 'max:500']);
        $data = $request->validate(['name' => 'required|string|max:80', 'email' => 'nullable|email:rfc|max:254',
            'secondary_email' => 'nullable|email:rfc|max:254', 'owner_email' => 'nullable|email:rfc|max:254', 'phone' => 'nullable|string|max:30',
            'whatsapp' => ['nullable', 'regex:/\A\+?[1-9]\d{8,14}\z/'], 'hours' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:200', 'announcement' => 'nullable|string|max:140',
            'callout_fee' => ['required', 'regex:'.OwnerCatalogController::AMOUNT], 'callout_terms' => 'required|string|max:500',
            'currency' => ['required', 'regex:/\A[A-Z]{3}\z/'], 'symbol' => 'required|string|max:6',
            'tax_bps' => 'required|integer|between:0,10000', 'cod' => 'nullable|boolean', 'bank' => 'nullable|boolean',
            'bank_instructions' => 'nullable|string|max:1200', 'photo' => ['nullable', ...Images::RULES],
            'primary' => 'required|hex_color|size:7', 'secondary' => 'required|hex_color|size:7',
            'accent' => 'required|hex_color|size:7', 'promotion' => 'required|hex_color|size:7', ...$socialRules]);
        if ($data['currency'] !== $settings->get('currency') && Order::exists()) {
            throw ValidationException::withMessages(['currency' => 'Currency cannot change after orders have been recorded.']);
        }
        foreach (['primary', 'secondary'] as $key) {
            if ($this->contrastOnWhite($data[$key]) < 4.5) {
                throw ValidationException::withMessages([$key => 'Use a darker colour with at least 4.5:1 contrast against white.']);
            }
        }
        $data['callout_fee'] = Money::minor($data['callout_fee']);
        $data['cod'] = (int) $request->boolean('cod');
        $data['bank'] = (int) $request->boolean('bank');
        if ($data['bank'] && empty($data['bank_instructions'])) {
            throw ValidationException::withMessages(['bank_instructions' => 'Enter the payment instructions before enabling bank transfer.']);
        }
        $this->saveWithImage($request, $data, $settings->get('logo'), 'branding', 'logo', function (array $data) use ($request, $settings) {
            $settings->save($data);
            $this->writeAudit($request, 'settings.saved', 'settings');
        });

        return back()->with('status', 'Settings saved.');
    }

    private function contrastOnWhite(string $hex): float
    {
        $components = array_map(fn ($pair) => hexdec($pair) / 255, str_split(substr($hex, 1), 2));
        [$r,$g,$b] = array_map(fn (float $c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $components);

        return 1.05 / ($r * 0.2126 + $g * 0.7152 + $b * 0.0722 + 0.05);
    }

    private function saveWithImage(Request $request, array $data, ?string $old, string $directory, string $field, callable $save): void
    {
        $path = $request->hasFile('photo') ? app(Images::class)->save($request->file('photo'), $directory) : null;
        if ($path) {
            $data[$field] = 'storage/'.$path;
        }
        try {
            DB::transaction(fn () => $save($data), 3);
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }
        if ($path && $old && str_starts_with($old, 'storage/'.$directory.'/')) {
            Storage::disk('public')->delete(substr($old, 8));
        }
    }

    public function reviews()
    {
        return $this->records(Review::with(['user', 'product'])->latest('id')->paginate(20), 'reviews', 'Product reviews');
    }

    public function review(Request $request, Review $review)
    {
        $request->validate(['approved' => 'required|boolean']);
        $review->update(['approved' => $request->boolean('approved')]);
        $this->writeAudit($request, 'review.moderated', 'review', $review->id);

        return back()->with('status', 'Review updated.');
    }

    public function customers()
    {
        return $this->records(User::doesntHave('roles')->withCount(['orders', 'bookings'])->latest('id')->paginate(20), 'customers', 'Customers');
    }

    public function subscribers()
    {
        return $this->records(NewsletterSubscriber::latest('id')->paginate(25), 'subscribers', 'Newsletter subscribers');
    }

    public function audit()
    {
        return $this->records(AuditLog::latest('id')->paginate(30), 'audit', 'Audit log');
    }

    public function users()
    {
        $roles = Role::where('name', '!=', 'Super Administrator')->orderBy('name')->get();

        return $this->records(User::with('roles')->latest('id')->paginate(20), 'users', 'Users and roles', compact('roles'));
    }

    public function user(Request $request, User $user)
    {
        abort_unless($request->user()->roles()->where('name', 'Super Administrator')->exists(), 403);
        abort_if($user->is($request->user()) || $user->roles()->where('name', 'Super Administrator')->exists(), 403);
        $input = $request->validate(['roles' => 'nullable|array', 'roles.*' => ['integer', 'distinct',
            Rule::exists('roles', 'id')->whereNot('name', 'Super Administrator')]]);
        DB::transaction(function () use ($request, $user, $input) {
            $user->roles()->sync($input['roles'] ?? []);
            $this->writeAudit($request, 'roles.changed', 'user', $user->id);
        });

        return back()->with('status', 'Roles updated.');
    }

    private function records($items, string $kind, string $title, array $more = [])
    {
        return view('owner.records', compact('items', 'kind', 'title') + $more);
    }

    private function writeAudit(Request $request, string $action, string $subject, ?int $id = null): void
    {
        AuditLog::create(['action' => $action, 'subject' => $subject, 'subject_id' => $id, 'user_id' => $request->user()->id]);
    }
}
