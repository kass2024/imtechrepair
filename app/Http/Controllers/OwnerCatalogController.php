<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\StoreNotifications;
use App\Support\Images;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerCatalogController
{
    public const AMOUNT = '/\A\d{1,9}(?:\.\d{1,2})?\z/';

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'state' => ['nullable', Rule::in(['published', 'draft'])],
        ]);
        $query = $filters['q'] ?? null;
        $state = $filters['state'] ?? null;
        $products = Product::with(['category', 'variants', 'images'])
            ->when($query !== null, fn ($products) => $products->where(fn ($q) => $q
                ->where('name', 'like', '%'.$query.'%')->orWhere('sku', 'like', '%'.$query.'%')))
            ->when($state, fn ($products) => $products->where('active', $state === 'published'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('owner.products', compact('products', 'query', 'state'));
    }

    public function edit(?Product $product = null)
    {
        $product ??= new Product(['low_stock' => 3]);
        $product->load(['images', 'variants']);
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('owner.product', compact('product', 'categories', 'brands'));
    }

    public function save(Request $request, Images $images, ?Product $product = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:100', Rule::unique('products')->ignore($product?->id)],
            'sku' => ['required', 'string', 'max:80', Rule::unique('products')->ignore($product?->id), Rule::unique('product_variants')],
            'barcode' => 'nullable|string|max:80',
            'category_id' => 'required|exists:categories,id', 'brand_id' => 'nullable|exists:brands,id',
            'summary' => 'required|string|max:500', 'description' => 'required|string|max:15000', 'specs' => 'nullable|string|max:4000',
            'price' => ['nullable', 'regex:'.self::AMOUNT], 'sale_price' => ['nullable', 'regex:'.self::AMOUNT],
            'cost_price' => ['nullable', 'regex:'.self::AMOUNT], 'stock' => 'nullable|integer|min:0|max:1000000',
            'low_stock' => 'required|integer|min:0|max:1000000', 'weight_grams' => 'nullable|integer|min:0|max:10000000',
            'dimensions' => 'nullable|string|max:100', 'active' => 'nullable|boolean', 'featured' => 'nullable|boolean',
            'seo_title' => 'nullable|string|max:100', 'seo_description' => 'nullable|string|max:200',
            'photos' => 'nullable|array|max:8', 'photos.*' => Images::RULES,
        ]);
        foreach (['price', 'sale_price', 'cost_price'] as $key) {
            $data[$key] = isset($data[$key]) ? Money::minor($data[$key]) : null;
        }
        if ($data['sale_price'] !== null && $data['price'] === null) {
            throw ValidationException::withMessages(['price' => 'Enter a regular price before adding a sale price.']);
        }
        if ($data['sale_price'] !== null && $data['sale_price'] >= $data['price']) {
            throw ValidationException::withMessages(['sale_price' => 'The sale price must be lower than the regular price.']);
        }
        if (! $request->user()->can('payments')) {
            unset($data['cost_price']);
        }
        if (! $request->user()->can('inventory') || ! isset($data['stock'])) {
            unset($data['stock']);
        }
        $data['slug'] = Str::slug($data['slug'] ?? ($product?->exists ? $product->slug : $data['name']));
        if (! $data['slug'] || Product::where('slug', $data['slug'])->when($product?->exists, fn ($q) => $q->whereKeyNot($product->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'Choose a unique URL slug.']);
        }
        $data['weight_grams'] ??= 0;
        $data['active'] = $request->boolean('active');
        $data['featured'] = $request->boolean('featured');
        $data['specifications'] = collect(preg_split('/\R/', $data['specs'] ?? ''))->filter()
            ->mapWithKeys(function ($line) {
                [$name, $value] = array_pad(explode(':', $line, 2), 2, '');

                return $value !== '' ? [trim($name) => trim($value)] : [];
            })->all();
        $paths = [];
        try {
            foreach ($request->file('photos', []) as $photo) {
                $paths[] = 'storage/'.$images->save($photo, 'products');
            }
            $product = DB::transaction(function () use ($request, $product, $data, $paths) {
                $product = $product?->exists ? Product::lockForUpdate()->findOrFail($product->id) : new Product;
                $previous = $product->stock ?? 0;
                if ($product->exists && $product->variants()->exists()) {
                    unset($data['stock']);
                }
                if ($product->images()->count() + count($paths) > 12) {
                    throw ValidationException::withMessages(['photos' => 'A product can have up to 12 images.']);
                }
                $product->fill(collect($data)->except(['photos', 'specs'])->all());
                $product->save();
                $this->movement($product, null, ($product->stock ?? 0) - $previous, $request->user()->id, 'product_edit');
                $position = (int) $product->images()->max('position');
                foreach ($paths as $path) {
                    $product->images()->create(['path' => $path, 'alt' => $product->name, 'position' => ++$position]);
                }
                $this->audit($request, $product, 'product.saved');

                return $product;
            }, 3);
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                Storage::disk('public')->delete(substr($path, 8));
            }
            throw $error;
        }

        return redirect()->route('owner.products.edit', $product->id)->with('status', 'Product saved.');
    }

    public function deleteImage(Request $request, Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);
        $path = DB::transaction(function () use ($request, $product, $image) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $image = $product->images()->whereKey($image->id)->firstOrFail();
            $image->delete();
            $this->audit($request, $product, 'product.image_removed');

            return $image->path;
        }, 3);

        if (str_starts_with($path, 'storage/products/') && ! ProductImage::where('path', $path)->exists()) {
            Storage::disk('public')->delete(substr($path, 8));
        }

        return back()->with('status', 'Image removed.');
    }

    public function coverImage(Request $request, Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($request, $product, $image): void {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $images = $product->images()->get();
            $cover = $images->findOrFail($image->id);

            $cover->update(['position' => 0]);
            foreach ($images->reject(fn (ProductImage $picture) => $picture->is($cover))->values() as $index => $picture) {
                $picture->update(['position' => $index + 1]);
            }

            $this->audit($request, $product, 'product.cover_updated');
        }, 3);

        return back()->with('status', 'Cover image updated.');
    }

    public function variant(Request $request, Product $product, ?ProductVariant $variant = null)
    {
        if ($variant?->exists) {
            abort_unless($variant->product_id === $product->id, 404);
        }
        $input = $request->validate(['name' => 'required|string|max:120',
            'sku' => ['required', 'string', 'max:80', Rule::unique('product_variants')->ignore($variant?->id), Rule::unique('products')],
            'price' => ['nullable', 'regex:'.self::AMOUNT], 'stock' => 'nullable|integer|min:0|max:1000000', 'active' => 'nullable|boolean']);
        $input['price'] = isset($input['price']) ? Money::minor($input['price']) : null;
        $input['active'] = $request->boolean('active');
        if (! $request->user()->can('inventory') || ! isset($input['stock'])) {
            unset($input['stock']);
        }
        DB::transaction(function () use ($request, $product, $variant, $input) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            // Existing simple reservations must remain restorable to the simple SKU.
            if (! $variant?->exists && ! $product->variants()->exists()
                && ($product->stock > 0 || DB::table('order_items')->where('product_id', $product->id)->exists())) {
                throw ValidationException::withMessages(['variant' => 'Create variations before stocking or selling the simple SKU.']);
            }
            $variant = $variant?->exists ? ProductVariant::lockForUpdate()->findOrFail($variant->id) : $product->variants()->make();
            $prior = $variant->stock ?? 0;
            $variant->fill($input);
            $variant->save();
            $this->movement($product, $variant, ($variant->stock ?? 0) - $prior, $request->user()->id, 'variant_edit');
            $this->audit($request, $product, 'product.variant_saved');
        }, 3);

        return back()->with('status', 'Variation saved.');
    }

    public function inventory()
    {
        $products = Product::with('variants')->orderBy('name')->paginate(15, pageName: 'items')->withQueryString();
        $movements = InventoryMovement::with(['product', 'variant'])->latest('id')->paginate(20, pageName: 'movements')->withQueryString();

        return view('owner.inventory', compact('products', 'movements'));
    }

    public function adjust(Request $request, Product $product)
    {
        $input = $request->validate(['variant' => 'nullable|integer', 'quantity' => 'required|integer|between:-1000000,1000000|not_in:0',
            'reason' => 'required|in:stock_in,stock_out,adjustment']);
        DB::transaction(function () use ($request, $product, $input) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $variant = isset($input['variant']) ? $product->variants()->lockForUpdate()->findOrFail($input['variant']) : null;
            if (! $variant && $product->variants()->exists()) {
                throw ValidationException::withMessages(['variant' => 'Choose the variation to adjust.']);
            }
            $record = $variant ?? $product;
            $change = (int) $input['quantity'];
            $stock = $record->stock + $change;
            if ($stock < 0 || $stock > 1000000 || ($input['reason'] === 'stock_in' && $change < 0)
                || ($input['reason'] === 'stock_out' && $change > 0)) {
                throw ValidationException::withMessages(['quantity' => 'Use a valid stock change for this movement type.']);
            }
            $before = $record->stock;
            $record->update(['stock' => $stock]);
            $this->movement($product, $variant, $change, $request->user()->id, $input['reason']);
            $this->audit($request, $product, 'inventory.adjusted');
            if ($stock <= $product->low_stock && $before > $product->low_stock) {
                app(StoreNotifications::class)->owner('Low stock', $record->sku.' has '.$stock.' available.');
            }
        }, 3);

        return back()->with('status', 'Stock adjusted.');
    }

    private function movement(Product $product, ?ProductVariant $variant, int $change, int $user, string $reason): void
    {
        if ($change !== 0) {
            InventoryMovement::create(['product_id' => $product->id, 'product_variant_id' => $variant?->id,
                'quantity' => $change, 'user_id' => $user, 'reason' => $reason]);
        }
    }

    private function audit(Request $request, Product $product, string $action): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject' => 'product', 'subject_id' => $product->id]);
    }
}
