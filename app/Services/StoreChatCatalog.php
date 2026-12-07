<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class StoreChatCatalog
{
    private const MATCHES = [
        'chargers' => '/\b(chargers?|charging adapter|power adapters?|power bricks?)\b/i',
        'drive-enclosures' => '/\b(enclosures?|drive casings?|hard drive cases?|sata docking station)\b/i',
        'external-hard-drives' => '/\b(external (hard )?drives?|portable (external )?hard drives?)\b/i',
        'components' => '/\b(graphics cards?|gpu|processors?|motherboards?|ram|memory modules?|laptop (screens?|keyboards?)|power supply|cpu cooler)\b/i',
        'cables' => '/\b(cables?|power leads?|hdmi|vga|displayport|cat[56]e?)\b/i',
        'monitors' => '/\b(monitors?|displays?|portable screens?)\b/i',
        'accessories' => '/\b(laptop (bags?|sleeves?|backpacks?|stands?|cooling pads?|batteries)|accessories|headphones?|headsets?|keyboards?|mouse|mice|webcams?|backpacks?|speakers?|docking stations?|usb hubs?|ups)\b/i',
        'laptops' => '/\b(laptops?|notebooks?|chromebooks?|macbooks?|2.in.1)\b/i',
        'desktops' => '/\b(desktops?|gaming pc|office pc|mini pc|all.in.one computer)\b/i',
        'printers' => '/\b(printers?|printing|printer ink|toner|ink cartridges?)\b/i',
        'networking' => '/\b(routers?|wi.fi|mesh wi.fi|networking|network switches?|ethernet adapters?|bluetooth adapters?)\b/i',
        'storage' => '/\b(storage|ssd|nvme|hard drives?|flash drives?|memory cards?|usb sticks?)\b/i',
    ];

    private const STOP_WORDS = ['the', 'are', 'and', 'for', 'have', 'can', 'could', 'please', 'looking', 'show', 'what', 'you', 'with', 'which', 'that', 'any', 'available', 'want', 'need', 'products', 'product', 'stock', 'items', 'item', 'shop', 'store', 'sell', 'buy', 'help', 'about', 'recommend', 'under', 'below', 'budget', 'max', 'maximum', 'only', 'rand', 'zar', 'good', 'best', 'price', 'options', 'also', 'would', 'something', 'cheaper'];

    public function search(string $message, array $history): array
    {
        $lastCustomerMessages = array_reverse(array_column(array_filter($history, fn (array $turn) => $turn['role'] === 'user'), 'message'));
        $categorySlug = $this->category($message);
        $budget = $this->budget($message);
        $stockOnly = preg_match('/\b(in stock|available now|ready to (buy|ship)|what can i buy today)\b/i', $message) === 1;
        $words = $this->words($message);
        if (! $categorySlug && ($budget !== null || $stockOnly || $words !== [] || preg_match('/\b(ones?|those|it|cheaper|that)\b/i', $message))) {
            foreach ($lastCustomerMessages as $previous) {
                $categorySlug = $this->category($previous);
                if ($categorySlug) {
                    break;
                }
            }
        }
        if ($budget === null && $categorySlug && $lastCustomerMessages !== [] && $this->category($message) === null) {
            $budget = $this->budget($lastCustomerMessages[0]);
        }

        $category = $categorySlug ? Category::where('slug', $categorySlug)->first() : null;
        $query = Product::live()->with(['category:id,name', 'brand:id,name', 'images', 'variants:id,product_id,active,stock']);
        if ($category) {
            $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('categories.id', $category->id)
                ->orWhere('parent_id', $category->id));
        } elseif ($words !== [] && ! $stockOnly && $budget === null) {
            $patterns = array_map(fn (string $word) => '%'.$word.'%', $words);
            $query->where(function (Builder $search) use ($patterns) {
                foreach ($patterns as $pattern) {
                    $search->orWhere('name', 'like', $pattern)->orWhere('sku', 'like', $pattern)
                        ->orWhereHas('brand', fn (Builder $brand) => $brand->where('name', 'like', $pattern));
                }
            });
        }

        if ($stockOnly) {
            $query->inStock();
        }
        if ($budget !== null) {
            $query->whereNotNull('price')->whereRaw('COALESCE(sale_price, price) <= ?', [$budget]);
        }
        if ($words !== [] && ($category || ! $stockOnly)) {
            $patterns = array_map(fn (string $word) => '%'.$word.'%', $words);
            $query->orderByRaw(implode(' + ', array_fill(0, count($patterns), 'CASE WHEN name LIKE ? THEN 1 ELSE 0 END')).' DESC', $patterns);
        }

        $products = $category || $words !== [] || $stockOnly || $budget !== null
            ? $query->orderByDesc('featured')->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')->orderBy('id')->limit(12)->get()
            : collect();

        return ['category' => $category, 'budget' => $budget, 'stock_only' => $stockOnly, 'products' => $products];
    }

    private function category(string $message): ?string
    {
        foreach (self::MATCHES as $category => $pattern) {
            if (preg_match($pattern, $message)) {
                return $category;
            }
        }

        return null;
    }

    private function budget(string $message): ?int
    {
        if (! preg_match('/\b(?:under|up to|below|less than|max(?:imum)?(?: of)?|budget(?: is| of)?)\s*(?:r(?:and)?|zar)?\s*(\d{1,3}(?:[ ,]\d{3})+|\d{1,8})(?:\.(\d{1,2}))?\s*(k\b)?/i', $message, $match)) {
            return null;
        }
        $whole = str_replace([',', ' '], '', $match[1]);
        if (strlen($whole) > 9) {
            return null;
        }
        $amount = $whole.(isset($match[2]) && $match[2] !== '' ? '.'.$match[2] : '');

        return Money::minor($amount) * (empty($match[3]) ? 1 : 1000);
    }

    private function words(string $message): array
    {
        return collect(preg_split('/[^\p{L}\p{N}-]+/u', mb_strtolower($message), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! preg_match('/^r?\d+(?:k)?$/i', $word))
            ->diff(self::STOP_WORDS)
            ->map(fn (string $word) => match ($word) {
                'school', 'study', 'university', 'college' => 'student',
                default => Str::singular($word),
            })
            ->unique()->take(10)->values()->all();
    }
}
