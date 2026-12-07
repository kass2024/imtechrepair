<?php

namespace App\Services;

use App\Jobs\SendStoreEmail;
use App\Models\Booking;
use App\Models\Order;
use App\Support\StoreSettings;

class StoreNotifications
{
    public function __construct(private StoreSettings $settings) {}

    public function send(?string $email, string $subject, string $copy, ?string $url = null): void
    {
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            SendStoreEmail::dispatch($email, $subject, $copy, $url)->afterCommit();
        }
    }

    public function owner(string $subject, string $copy, ?string $url = null): void
    {
        $this->send($this->settings->get('owner_email') ?: $this->settings->get('email'), $subject, $copy, $url);
    }

    public function order(Order $order, string $subject, string $copy): void
    {
        $this->send($order->email, $subject.' '.$order->reference, $copy, route('orders.show', $order->public_token));
    }

    public function booking(Booking $booking, string $subject, string $copy): void
    {
        $this->send($booking->email, $subject.' '.$booking->reference, $copy, route('bookings.show', $booking->public_token));
    }
}
