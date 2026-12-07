<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Models\ServiceOffering;
use App\Services\StoreNotifications;
use App\Support\Images;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupportController
{
    public function bookingForm()
    {
        return view('shop.booking', ['services' => ServiceOffering::where('active', true)->orderBy('id')->get()]);
    }

    public function book(Request $request, StoreSettings $settings, StoreNotifications $notify, Images $images)
    {
        $input = $request->validate(['service_offering_id' => 'required|integer',
            'name' => 'required|string|max:120', 'email' => 'required|email:rfc|max:254',
            'phone' => ['required', 'regex:/\A[+0-9 ()\-]{7,30}\z/'],
            'mode' => ['required', Rule::in(array_keys(Booking::MODES))], 'address' => 'nullable|required_if:mode,onsite|string|max:250',
            'issue' => 'required|string|min:10|max:3000', 'preferred_at' => 'nullable|required_if:mode,onsite|date_format:Y-m-d\TH:i',
            'photo' => ['nullable', ...Images::RULES], 'consent' => 'accepted']);
        $service = ServiceOffering::where('active', true)->findOrFail($input['service_offering_id']);
        if (! $service->{$input['mode']}) {
            throw ValidationException::withMessages(['mode' => 'Choose an assistance mode offered for this service.']);
        }
        $preferred = ! empty($input['preferred_at']) ? Carbon::createFromFormat('!Y-m-d\TH:i', $input['preferred_at'], config('store.timezone'))->utc() : null;
        if ($preferred?->isPast() || $preferred?->isAfter(now()->addMonths(6))) {
            throw ValidationException::withMessages(['preferred_at' => 'Choose a date in the future and within the next six months.']);
        }
        $path = $request->hasFile('photo') ? $images->save($request->file('photo'), 'booking-photos', private: true) : null;
        try {
            $booking = Booking::create([
                'user_id' => $request->user()?->id, 'service_offering_id' => $service->id,
                'reference' => 'BK-'.Str::upper(Str::random(12)), 'public_token' => Str::uuid()->toString(),
                'name' => $input['name'], 'email' => $input['email'], 'phone' => $input['phone'],
                'mode' => $input['mode'], 'address' => $input['mode'] === 'onsite' ? $input['address'] : null,
                'issue' => $input['issue'], 'preferred_at' => $preferred, 'attachment' => $path,
                'status' => 'requested', 'callout_fee' => $input['mode'] === 'onsite' ? (int) $settings->get('callout_fee') : 0,
                'currency' => $settings->get('currency'),
            ]);
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        $notify->booking($booking, 'Support request received', 'We will contact you to confirm availability and discuss any additional costs.');
        $notify->owner('New support request '.$booking->reference, 'Review the request and confirm an appointment.', route('owner.bookings.edit', $booking));

        return redirect()->route('bookings.show', $booking->public_token);
    }

    public function booking(string $token)
    {
        return view('shop.booking-receipt', ['booking' => Booking::where('public_token', $token)->with('service')->firstOrFail()]);
    }

    public function inquiry(Request $request, StoreNotifications $notify)
    {
        $input = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email:rfc|max:254',
            'subject' => 'required|string|max:150', 'message' => 'required|string|min:10|max:3000', 'consent' => 'accepted']);
        $inquiry = Inquiry::create($input);
        $notify->send($inquiry->email, 'Message received', 'Thank you for contacting us. We will respond to your enquiry by email.');
        $notify->owner('New contact message', 'A new enquiry is available in the owner dashboard.', route('owner.messages.edit', $inquiry));

        return redirect()->route('contact')->with('status', 'Your message has been sent.');
    }

    public function subscribe(Request $request, StoreNotifications $notify)
    {
        $input = $request->validate(['email' => 'required|email:rfc|max:254', 'marketing_consent' => 'accepted']);
        $subscriber = NewsletterSubscriber::firstOrCreate(['email' => Str::lower($input['email'])],
            ['token' => Str::uuid(), 'consented_at' => now()]);
        if ($subscriber->unsubscribed_at) {
            $subscriber->update(['unsubscribed_at' => null, 'consented_at' => now(), 'token' => Str::uuid()]);
        }
        if ($subscriber->wasRecentlyCreated || $subscriber->wasChanged('unsubscribed_at')) {
            $notify->send($subscriber->email, 'Newsletter subscription', 'Thank you for subscribing. Use this link to manage your subscription.',
                route('newsletter.unsubscribe', $subscriber->token));
        }

        return back()->with('status', 'Your newsletter preference has been saved.');
    }

    public function unsubscribe(Request $request, string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        if ($request->isMethod('post')) {
            $subscriber->update(['unsubscribed_at' => now()]);

            return redirect()->route('home')->with('status', 'You have unsubscribed.');
        }

        return view('shop.unsubscribe', compact('token'));
    }
}
