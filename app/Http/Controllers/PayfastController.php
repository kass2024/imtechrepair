<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders;
use App\Services\PayfastGateway;
use App\Services\StoreNotifications;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayfastController
{
    public function __invoke(Request $request, PayfastGateway $gateway, Orders $orders)
    {
        abort_unless($gateway->enabled(), 404);
        abort_unless($request->isMethod('post') && $request->is('payments/payfast/notify')
            && str_starts_with(strtolower($request->header('Content-Type', '')), 'application/x-www-form-urlencoded'), 415);
        $body = $request->getContent();
        abort_unless(strlen($body) <= 16000, 413);
        // Keep original field ordering and empty values for the Payfast signature.
        $fields = [];
        foreach (explode('&', $body) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $name = urldecode($name);
            abort_unless(preg_match('/\A[A-Za-z0-9_]{1,80}\z/', $name) && ! array_key_exists($name, $fields), 422);
            $fields[$name] = urldecode($value);
        }

        abort_unless($gateway->verifiesSignature($fields) && $gateway->trustedSource($request->server('REMOTE_ADDR')), 403);
        abort_unless(($fields['merchant_id'] ?? null) === (string) config('store.payments.payfast.merchant_id'), 403);

        $id = $fields['pf_payment_id'] ?? '';
        $reference = $fields['m_payment_id'] ?? '';
        $status = $fields['payment_status'] ?? '';
        $amount = $fields['amount_gross'] ?? '';
        abort_unless(preg_match('/\A\d{1,32}\z/', $id) && preg_match('/\AIT-[A-Z0-9]{12}\z/', $reference)
            && preg_match('/\A\d{1,9}\.\d{2}\z/', $amount) && in_array($status, ['COMPLETE', 'CANCELLED'], true), 422);

        $order = Order::where('reference', $reference)->firstOrFail();
        abort_unless($order->currency === 'ZAR' && $order->total === Money::minor($amount) && $order->payment?->gateway === 'payfast', 422);

        try {
            abort_unless($gateway->confirms($fields), 503);
        } catch (ConnectionException) {
            abort(503);
        }

        DB::transaction(function () use ($order, $orders, $id, $status) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            $fingerprint = hash('sha256', $order->reference.'|'.$id.'|'.$status);
            if ($payment->events()->where('fingerprint', $fingerprint)->exists()) {
                return;
            }
            abort_if(Payment::where('gateway', 'payfast')->where('gateway_reference', $id)->whereKeyNot($payment->id)->exists(), 409);
            if ($status === 'COMPLETE' && in_array($payment->status, ['pending', 'failed'], true)) {
                $orders->markPaid($order, $payment, $id);
            } elseif ($status === 'COMPLETE') {
                // A second real charge needs the owner's attention, while the original payment stays linked.
                app(StoreNotifications::class)->owner('Additional Payfast charge '.$order->reference,
                    'Verify Payfast transaction '.$id.' and resolve the extra charge.', route('owner.orders.edit', $order));
            } elseif ($payment->status === 'pending') {
                $payment->update(['status' => 'failed']);
            }
            $payment->events()->create(['fingerprint' => $fingerprint, 'status' => $status, 'gateway_reference' => $id]);
        }, 3);

        return response('OK');
    }
}
