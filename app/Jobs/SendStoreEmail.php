<?php

namespace App\Jobs;

use App\Support\StoreSettings;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class SendStoreEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public ?string $replyTo = null;

    public function __construct(
        public string $recipient,
        public string $subject,
        public string $copy,
        public ?string $url = null,
        ?string $replyTo = null,
    ) {
        $this->replyTo = $replyTo;
    }

    public function handle(StoreSettings $settings): void
    {
        $brand = $settings->get('name');
        Mail::send('mail.store', ['brand' => $brand, 'heading' => $this->subject, 'copy' => $this->copy, 'url' => $this->url],
            function (Message $message) use ($brand) {
                $message->to($this->recipient)->subject($brand.' — '.$this->subject);
                if ($this->replyTo) {
                    $message->replyTo($this->replyTo);
                }
            });
    }
}
