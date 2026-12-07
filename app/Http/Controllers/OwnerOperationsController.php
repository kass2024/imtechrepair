<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Orders;
use App\Services\StoreNotifications;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OwnerOperationsController
{
    public const BOOKING_TRANSITIONS = [
        'requested' => ['confirmed', 'cancelled'],
        'confirmed' => ['in_progress', 'completed', 'cancelled'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function dashboard(Request $request)
    {
        [$start, $end] = $this->range($request);
        $when = [$start, $end];
        $orders = Order::whereBetween('created_at', $when);
        $payments = Payment::whereIn('status', ['successful', 'refunded'])->whereBetween('verified_at', $when);
        $sales = (int) (clone $payments)->sum('amount');
        $refunds = (int) Refund::whereBetween('created_at', $when)->sum('amount');
        $simple = Product::live()->doesntHave('variants');
        $variants = ProductVariant::where('product_variants.active', true)->join('products', 'products.id', '=', 'product_variants.product_id')->where('products.active', true);
        $metrics = [
            'Gross sales' => Money::display($sales), 'Net sales after refunds' => Money::display($sales - $refunds), 'Refunds' => Money::display($refunds),
            'Orders' => (clone $orders)->count(), 'Completed orders' => (clone $orders)->where('status', 'delivered')->count(),
            'Awaiting payment' => Order::where('status', 'pending_payment')->count(),
            'Open bookings' => Booking::whereIn('status', ['requested', 'confirmed', 'in_progress'])->count(),
            'Unread enquiries' => Inquiry::whereNull('resolved_at')->count(),
            'Products' => Product::count(), 'Customer accounts' => User::doesntHave('roles')->count(),
            'Low-stock SKUs' => (clone $simple)->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock')->count()
                + (clone $variants)->where('product_variants.stock', '>', 0)->whereColumn('product_variants.stock', '<=', 'products.low_stock')->count(),
            'Out-of-stock SKUs' => (clone $simple)->where('stock', 0)->count() + (clone $variants)->where('product_variants.stock', 0)->count(),
        ];
        $recentOrders = (clone $orders)->with('payment')->latest('id')->limit(6)->get();
        $recentBookings = Booking::with('service')->latest('id')->limit(6)->get();
        $gateways = (clone $payments)->selectRaw('gateway, SUM(amount) AS aggregate')->groupBy('gateway')->pluck('aggregate', 'gateway');
        $statuses = (clone $orders)->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $bestsellers = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')->join('payments', 'payments.order_id', '=', 'orders.id')
            ->whereBetween('payments.verified_at', $when)->where('payments.status', 'successful')->whereNotIn('orders.status', ['cancelled', 'returned'])
            ->selectRaw('order_items.name, SUM(order_items.quantity) AS units')->groupBy('order_items.name')->orderByDesc('units')->limit(6)->pluck('units', 'name');
        $recentPayments = (clone $payments)->with('order')->latest('verified_at')->limit(6)->get();
        $trends = (clone $payments)->selectRaw('DATE(verified_at) AS day, SUM(amount) AS aggregate')
            ->groupByRaw('DATE(verified_at)')->orderByDesc('day')->limit(60)->pluck('aggregate', 'day')->reverse();

        return view('owner.dashboard', compact('metrics', 'recentOrders', 'recentBookings', 'gateways', 'statuses', 'trends', 'recentPayments', 'bestsellers'));
    }

    private function range(Request $request): array
    {
        $filters = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $zone = config('store.timezone');
        $start = isset($filters['from']) ? Carbon::parse($filters['from'], $zone) : now($zone)->subDays(29);
        $end = isset($filters['to']) ? Carbon::parse($filters['to'], $zone) : now($zone);
        if ($start->startOfDay()->gt($end->endOfDay()) || $start->diffInDays($end) > 366) {
            throw ValidationException::withMessages(['from' => 'Choose a date range of up to one year.']);
        }

        return [$start->utc(), $end->utc()];
    }

    public function export(Request $request)
    {
        $range = $this->range($request);

        return response()->streamDownload(function () use ($range) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Reference', 'Date UTC', 'Order status', 'Payment status', 'Currency', 'Subtotal', 'Discount', 'Delivery', 'Tax', 'Total'], escape: '');
            Order::whereBetween('created_at', $range)->with('payment')->chunkById(100, function ($orders) use ($stream) {
                foreach ($orders as $order) {
                    fputcsv($stream, [$order->reference, $order->created_at->toDateTimeString(), $order->status,
                        $order->payment->status, $order->currency, Money::decimal($order->subtotal), Money::decimal($order->discount),
                        Money::decimal($order->shipping), Money::decimal($order->tax), Money::decimal($order->total)], escape: '');
                }
            });
            fclose($stream);
        }, 'imtechrepair-orders.csv', ['Content-Type' => 'text/csv']);
    }

    public function orders(Request $request)
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(Orders::TRANSITIONS))]])['status'] ?? null;
        $orders = Order::with('payment')->when($status, fn ($query) => $query->where('status', $status))->latest('id')->paginate(20)->withQueryString();

        return view('owner.orders', compact('orders', 'status'));
    }

    public function editOrder(Order $order)
    {
        return view('owner.order', ['order' => $order->load(['payment.refunds', 'payment.events', 'items', 'history', 'returns'])]);
    }

    public function saveOrder(Request $request, Order $order, Orders $orders)
    {
        $input = $request->validate(['status' => ['required', Rule::in(array_keys(Orders::TRANSITIONS))],
            'tracking' => 'nullable|string|max:180', 'owner_note' => 'nullable|string|max:2000']);
        $orders->transition($order, $input['status'], $request->user()->id, $input);

        return back()->with('status', 'Order updated.');
    }

    public function payment(Request $request, Order $order, Orders $orders)
    {
        $input = $request->validate(['reference' => 'required|string|max:180']);
        DB::transaction(function () use ($request, $order, $orders, $input) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            abort_unless(in_array($payment->gateway, ['cod', 'bank'], true) && $payment->status === 'pending', 409);
            if (Payment::where('gateway', $payment->gateway)->where('gateway_reference', $input['reference'])->whereKeyNot($payment->id)->exists()) {
                throw ValidationException::withMessages(['reference' => 'This payment reference is already recorded.']);
            }
            $orders->markPaid($order, $payment, $input['reference']);
            $this->audit($request, 'order.payment_recorded', 'order', $order->id);
        }, 3);

        return back()->with('status', 'Payment recorded.');
    }

    public function refund(Request $request, Order $order, StoreNotifications $notify)
    {
        $input = $request->validate(['amount' => ['required', 'regex:'.OwnerCatalogController::AMOUNT],
            'reference' => 'required|string|max:180', 'reason' => 'required|string|max:240']);
        DB::transaction(function () use ($request, $order, $input, $notify) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            if ($payment->refunds()->where('reference', $input['reference'])->exists()) {
                return;
            }
            $amount = Money::minor($input['amount']);
            $refunded = (int) $payment->refunds()->sum('amount');
            if ($payment->status !== 'successful' || $amount < 1 || $amount + $refunded > $payment->amount) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount within the remaining paid balance.']);
            }
            $payment->refunds()->create(['amount' => $amount, 'reference' => $input['reference'],
                'reason' => $input['reason'], 'user_id' => $request->user()->id]);
            if ($amount + $refunded === $payment->amount) {
                $payment->update(['status' => 'refunded']);
            }
            $notify->order($order, 'Refund recorded', 'A refund of '.Money::display($amount, $order->currency).' has been recorded.');
            $this->audit($request, 'order.refund_recorded', 'order', $order->id);
        }, 3);

        return back()->with('status', 'Refund recorded.');
    }

    public function returnRequest(Request $request, Order $order, ReturnRequest $returnRequest)
    {
        abort_unless($returnRequest->order_id === $order->id, 404);
        $data = $request->validate(['status' => 'required|in:requested,approved,declined,received', 'owner_note' => 'nullable|string|max:1500']);
        DB::transaction(function () use ($request, $order, $returnRequest, $data) {
            $returnRequest->update($data);
            $this->audit($request, 'return.updated', 'order', $order->id);
            if ($returnRequest->wasChanged('status')) {
                app(StoreNotifications::class)->order($order, 'Return update', 'Your return request is now '.$returnRequest->status.'.');
            }
        });

        return back()->with('status', 'Return request updated.');
    }

    public function bookings()
    {
        $bookings = Booking::with('service')->latest('id')->paginate(20);

        return view('owner.bookings', compact('bookings'));
    }

    public function editBooking(Booking $booking)
    {
        return view('owner.booking', ['booking' => $booking->load('service')]);
    }

    public function saveBooking(Request $request, Booking $booking, StoreNotifications $notify)
    {
        $input = $request->validate(['status' => ['required', Rule::in(array_keys(self::BOOKING_TRANSITIONS))],
            'confirmed_at' => 'nullable|date_format:Y-m-d\TH:i', 'extra_charges' => ['nullable', 'regex:'.OwnerCatalogController::AMOUNT],
            'owner_note' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($request, $booking, $input, $notify) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $status = $input['status'];
            $appointment = isset($input['confirmed_at'])
                ? Carbon::createFromFormat('!Y-m-d\TH:i', $input['confirmed_at'], config('store.timezone'))->utc() : null;
            if ($status !== $booking->status && ! in_array($status, self::BOOKING_TRANSITIONS[$booking->status], true)) {
                throw ValidationException::withMessages(['status' => 'This booking cannot move to that status.']);
            }
            if ($status === 'confirmed' && (! $appointment || ($appointment->isPast() && (! $booking->confirmed_at || $appointment->ne($booking->confirmed_at))))) {
                throw ValidationException::withMessages(['confirmed_at' => 'Set a valid appointment time when confirming a booking.']);
            }
            $booking->update(['status' => $status, 'confirmed_at' => $appointment,
                'extra_charges' => isset($input['extra_charges']) ? Money::minor($input['extra_charges']) : null,
                'owner_note' => $input['owner_note'] ?? null]);
            if ($booking->wasChanged(['status', 'confirmed_at'])) {
                $notify->booking($booking, 'Booking update', 'Your support request is '.$status.'. View the request for the latest appointment details.');
            }
            $this->audit($request, 'booking.updated', 'booking', $booking->id);
        }, 3);

        return back()->with('status', 'Booking updated.');
    }

    public function photo(Booking $booking)
    {
        abort_unless($booking->attachment && Storage::disk('local')->exists($booking->attachment), 404);

        return Storage::disk('local')->download($booking->attachment, $booking->reference.'.webp');
    }

    public function messages()
    {
        return view('owner.messages', ['messages' => Inquiry::latest('id')->paginate(20)]);
    }

    public function editMessage(Inquiry $inquiry)
    {
        return view('owner.message', compact('inquiry'));
    }

    public function saveMessage(Request $request, Inquiry $inquiry)
    {
        $request->validate(['resolved' => 'required|boolean']);
        $inquiry->update(['resolved_at' => $request->boolean('resolved') ? now() : null]);
        $this->audit($request, 'inquiry.updated', 'inquiry', $inquiry->id);

        return back()->with('status', 'Message updated.');
    }

    private function audit(Request $request, string $action, string $subject, int $id): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject' => $subject, 'subject_id' => $id]);
    }
}
