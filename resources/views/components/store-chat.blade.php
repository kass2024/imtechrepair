@props(['whatsapp' => null])
<div class="store-chat" data-store-chat data-endpoint="{{ route('store.chat') }}">
    <button class="store-chat-toggle" type="button" aria-expanded="false" aria-controls="store-chat-panel" data-chat-toggle>
        <x-icon name="message-circle" /> <span>Shop chat</span>
    </button>
    <section id="store-chat-panel" class="store-chat-panel" aria-label="Shop chat" hidden>
        <header class="store-chat-header">
            <div><strong>Shopping assistant</strong><small>Powered by Gemini</small></div>
            <button type="button" class="store-chat-close" aria-label="Close chat" data-chat-close><x-icon name="x" /></button>
        </header>
        <div class="store-chat-history" role="log" aria-label="Conversation" data-chat-history>
            <p class="store-chat-bubble">Hi! Ask me about products, stock, or IT support.</p>
        </div>
        <div class="store-chat-tools">
            <button type="button" data-chat-example="Which products are in stock?">Products in stock</button>
            <button type="button" data-chat-example="How do I book IT support?">Book IT support</button>
        </div>
        <form class="store-chat-form" method="post" action="{{ route('store.chat') }}" data-chat-form>
            @csrf
            <label class="sr-only" for="store-chat-message">Your message</label>
            <input id="store-chat-message" name="message" maxlength="360" placeholder="Ask about a product…" autocomplete="off" required>
            <button class="btn btn-primary" type="submit">Send</button>
        </form>
        <p class="store-chat-note">Messages go to Google Gemini. Keep private details out of chat. <a href="{{ route('contact') }}">Contact the store</a>@if($whatsapp) · <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif</p>
    </section>
</div>
