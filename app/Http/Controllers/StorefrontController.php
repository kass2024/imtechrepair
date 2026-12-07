<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ServiceOffering;
use App\Models\Wishlist;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use XMLWriter;

class StorefrontController
{
    private function products(): Builder
    {
        return Product::live()->with(['category', 'images', 'variants', 'brand'])->withAvg(['reviews as rating' => fn (Builder $query) => $query->where('approved', true)], 'rating');
    }

    public function home()
    {
        $banners = Banner::where('active', true)->orderBy('position')->orderBy('id')->get();
        $categories = Category::whereNull('parent_id')->orderBy('id')->limit(6)->get();
        $featured = $this->products()->where('featured', true)->latest('id')->limit(4)->get();
        $new = $this->products()->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->latest('id')->limit(8)->get()->whereNotIn('id', $featured->modelKeys())->take(4);
        $deals = $this->products()->whereNotNull('sale_price')->latest('id')->limit(4)->get();
        $bestsellers = $this->products()->addSelect(['units' => OrderItem::selectRaw('SUM(order_items.quantity)')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')->join('payments', 'payments.order_id', '=', 'orders.id')
            ->whereColumn('order_items.product_id', 'products.id')->where('payments.status', 'successful')
            ->whereNotIn('orders.status', ['cancelled', 'returned'])])
            ->whereHas('category')->orderByDesc('units')->limit(4)->get()->where('units', '>', 0);
        $brands = Brand::whereIn('id', Product::live()->whereNotNull('brand_id')->select('brand_id'))->orderBy('name')->limit(12)->get();

        $repairs = ServiceOffering::where('active', true)->whereIn('slug', array_keys(config('storefront.repair_photos')))->orderBy('id')->get();

        return view('shop.home', compact('banners', 'categories', 'featured', 'new', 'deals', 'bestsellers', 'brands', 'repairs'));
    }

    public function shop(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:100', 'brand' => 'nullable|string|max:100',
            'min' => ['nullable', 'regex:/\A\d{1,9}(?:\.\d{1,2})?\z/'], 'max' => ['nullable', 'regex:/\A\d{1,9}(?:\.\d{1,2})?\z/'],
            'rating' => 'nullable|integer|min:1|max:5', 'stock' => 'nullable|boolean', 'deals' => 'nullable|boolean', 'sort' => ['nullable', Rule::in(['latest', 'price-asc', 'price-desc', 'name'])],
            'view' => ['nullable', Rule::in(['grid', 'list'])]]);
        $query = $this->products();
        $this->search($query, $filters['q'] ?? null, rank: ! isset($filters['sort']));
        $query->when($filters['deals'] ?? false, fn (Builder $products) => $products->whereNotNull('sale_price'));
        $query->when($filters['category'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('category',
            fn (Builder $category) => $category->where('slug', $slug)->orWhereIn('parent_id', Category::where('slug', $slug)->select('id'))));
        $query->when($filters['brand'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('brand', fn (Builder $brand) => $brand->where('slug', $slug)));
        if (isset($filters['min'], $filters['max']) && Money::minor($filters['min']) > Money::minor($filters['max'])) {
            throw ValidationException::withMessages(['max' => 'Maximum price must be at least the minimum price.']);
        }
        foreach (['min' => '>=', 'max' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->whereRaw('COALESCE(sale_price, price) '.$operator.' ?', [Money::minor($filters[$key])]);
            }
        }
        $query->when($filters['stock'] ?? false, fn (Builder $q) => $q->inStock());
        if (isset($filters['rating'])) {
            $query->whereRaw('(SELECT AVG(reviews.rating) FROM reviews WHERE reviews.product_id = products.id AND reviews.approved = ?) >= ?', [true, $filters['rating']]);
        }
        match ($filters['sort'] ?? 'latest') {
            'price-asc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END, COALESCE(sale_price, price) ASC'),
            'price-desc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END, COALESCE(sale_price, price) DESC'),
            'name' => $query->orderBy('name'),
            default => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->latest('id'),
        };

        $products = $query->orderBy('id')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('shop.index', compact('products', 'categories', 'brands', 'filters'));
    }

    private function search(Builder $query, ?string $term, bool $rank): void
    {
        if ($term !== null && trim($term) !== '') {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($term));
            $query->where(fn (Builder $child) => $child
                ->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$term.'%'])
                ->orWhereRaw("sku LIKE ? ESCAPE '!'", [$term.'%'])
                ->orWhereRaw("summary LIKE ? ESCAPE '!'", ['%'.$term.'%']));
            if ($rank) {
                $query->orderByRaw("CASE WHEN name LIKE ? ESCAPE '!' OR sku LIKE ? ESCAPE '!' THEN 0 WHEN name LIKE ? ESCAPE '!' THEN 1 ELSE 2 END",
                    [$term.'%', $term.'%', '%'.$term.'%']);
            }
        }
    }

    public function suggestions(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:2|max:100']);
        $query = Product::live();
        $this->search($query, $data['q'], rank: true);

        return response()->json($query->orderBy('name')->limit(6)->get(['name', 'slug'])
            ->map(fn (Product $p) => ['name' => $p->name, 'url' => route('products.show', $p)]));
    }

    public function product(Request $request, Product $product)
    {
        abort_unless($product->active, 404);
        $product = $this->products()->findOrFail($product->id);
        $recentIds = $request->session()->get('recent_products', []);
        $recent = $this->products()->whereIn('id', $recentIds)->whereKeyNot($product->id)->limit(4)->get();
        $request->session()->put('recent_products', array_slice(array_unique([$product->id, ...$recentIds]), 0, 8));
        $related = $this->products()->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(4)->get();
        $reviews = $product->reviews()->with('user:id,name')->where('approved', true)->latest()->paginate(8);
        $saved = $request->user()
            ? Wishlist::where('user_id', $request->user()->id)->where('product_id', $product->id)->exists()
            : in_array($product->id, $request->session()->get('guest_wishlist', []), true);
        $structured = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'sku' => $product->sku,
            'description' => $product->summary];
        if ($product->price !== null && $product->variants->isEmpty()) {
            $structured['offers'] = ['@type' => 'Offer', 'url' => route('products.show', $product),
                'price' => Money::decimal($product->current_price), 'priceCurrency' => app(StoreSettings::class)->get('currency'),
                'availability' => 'https://schema.org/'.($product->available ? 'InStock' : 'OutOfStock')];
        }
        if ($product->picture) {
            $structured['image'] = asset($product->picture);
        }

        return view('shop.product', compact('product', 'related', 'recent', 'reviews', 'saved', 'structured'));
    }

    public function page(string $slug)
    {
        $page = Page::where('published', true)->where('slug', $slug)->firstOrFail();

        return view('shop.page', compact('page'));
    }

    public function sitemap()
    {
        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $add = function (string $url) use ($writer) {
            $writer->startElement('url');
            $writer->writeElement('loc', $url);
            $writer->endElement();
        };
        foreach (['home', 'shop', 'services', 'bookings.create', 'contact'] as $name) {
            $add(route($name));
        }
        foreach (Page::where('published', true)->cursor() as $page) {
            $add(route('page', $page->slug));
        }
        foreach (Product::live()->cursor() as $product) {
            $add(route('products.show', $product));
        }
        $writer->endElement();
        $writer->endDocument();

        return response($writer->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function services()
    {
        $services = ServiceOffering::where('active', true)->orderBy('id')->get();
        [$repairs, $otherServices] = $services->partition(fn (ServiceOffering $service) => array_key_exists($service->slug, config('storefront.repair_photos')));

        return view('shop.services', compact('repairs', 'otherServices'));
    }
}
