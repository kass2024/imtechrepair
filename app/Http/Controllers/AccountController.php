<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wishlist;
use App\Services\CartService;
use App\Services\StoreNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function show(Request $request, CartService $cart)
    {
        $user = $request->user();
        $cart->items($request);
        $orders = $user->orders()->with('payment')->latest('id')->paginate(10, pageName: 'orders');
        $bookings = $user->bookings()->with('service')->latest('id')->paginate(10, pageName: 'bookings');
        $addresses = $user->addresses()->get();

        return view('account.index', compact('user', 'orders', 'bookings', 'addresses'));
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate(['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30',
            'email' => ['required', 'email:rfc', 'max:254', Rule::unique('users')->ignore($user->id)]]);
        if ($user->roles()->exists() && $validated['email'] !== $user->email) {
            throw ValidationException::withMessages(['email' => 'A staff email change requires a maintenance command.']);
        }
        $user->fill($validated);
        if ($user->isDirty('email')) {
            $request->validate(['password' => 'required|current_password']);
            $user->email_verified_at = null;
        }
        $changed = $user->isDirty('email');
        $user->save();
        if ($changed) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Profile saved.');
    }

    public function address(Request $request, ?Address $address = null)
    {
        if ($address?->exists) {
            abort_unless($address->user_id === $request->user()->id, 404);
        }
        $input = $request->validate(['label' => 'required|string|max:30', 'address' => 'required|string|max:250',
            'town' => 'required|string|max:120', 'province' => ['required', Rule::in(config('store.provinces'))], 'postcode' => 'required|string|max:15']);
        if ($address?->exists) {
            $address->update($input);
        } else {
            $request->user()->addresses()->create($input);
        }

        return back()->with('status', 'Address saved.');
    }

    public function deleteAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $address->delete();

        return back()->with('status', 'Address removed.');
    }

    public function wishlist(Request $request)
    {
        $ids = $this->wishlistIds($request);
        $products = Product::live()->whereIn('id', $ids)->with(['category', 'images', 'variants'])->paginate(12);

        return view('shop.wishlist', compact('products'));
    }

    private function wishlistIds(Request $request): array
    {
        $guest = $request->session()->get('guest_wishlist', []);
        if (! $request->user()) {
            return $guest;
        }
        foreach (Product::live()->whereIn('id', $guest)->pluck('id') as $id) {
            Wishlist::firstOrCreate(['user_id' => $request->user()->id, 'product_id' => $id]);
        }
        $request->session()->forget('guest_wishlist');

        return Wishlist::where('user_id', $request->user()->id)->pluck('product_id')->all();
    }

    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->active, 404);
        $ids = $this->wishlistIds($request);
        $exists = in_array($product->id, $ids, true);
        if ($request->user()) {
            $key = ['user_id' => $request->user()->id, 'product_id' => $product->id];
            $exists ? Wishlist::where($key)->delete() : Wishlist::firstOrCreate($key);
        } else {
            $ids = $exists ? array_diff($ids, [$product->id]) : array_slice([$product->id, ...$ids], 0, 60);
            $request->session()->put('guest_wishlist', array_values($ids));
        }

        return back()->with('status', $exists ? 'Removed from your wishlist.' : 'Saved to your wishlist.');
    }

    public function review(Request $request, Product $product)
    {
        abort_unless($product->active && $request->user()->orders()->where('status', 'delivered')
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))->exists(), 403);
        $input = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'required|string|min:8|max:1200']);
        Review::updateOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id], $input + ['approved' => false]);

        return back()->with('status', 'Review submitted for approval.');
    }

    public function returnOrder(Request $request, string $token, StoreNotifications $notify)
    {
        $input = $request->validate(['reason' => 'required|string|min:8|max:1000']);
        DB::transaction(function () use ($token, $input, $notify) {
            $order = Order::where('public_token', $token)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'delivered', 409);
            if (! $order->returns()->whereIn('status', ['requested', 'approved', 'received'])->exists()) {
                $order->returns()->create($input);
                $notify->owner('Return request '.$order->reference, 'Review the request in the owner dashboard.', route('owner.orders.edit', $order));
            }
        }, 3);

        return back()->with('status', 'Return request recorded.');
    }

    public function deletion(Request $request, StoreNotifications $notify)
    {
        $request->validate(['password' => 'required|current_password']);
        $request->user()->update(['deletion_requested_at' => now()]);
        $notify->owner('Account deletion request', 'Review the requested deletion in Customers.', route('owner.customers'));

        return back()->with('status', 'Your account deletion request is recorded.');
    }
}
