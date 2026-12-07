@props(['whatsapp' => null])
<div class="store-chat" data-store-chat
    data-endpoint="{{ route('store.chat') }}"
    data-history-endpoint="{{ route('store.chat.history') }}"
    data-new-endpoint="{{ route('store.chat.new') }}">
    <button class="store-chat-toggle" type="button" aria-expanded="false" aria-controls="store-chat-panel" data-chat-toggle>
        <span class="store-chat-launch-icon"><x-icon name="message-circle" /></span><span>Shop chat</span>
    </button>
    <section id="store-chat-panel" class="store-chat-panel" aria-labelledby="store-chat-title" hidden>
        <header class="store-chat-header">
            <span class="store-chat-emblem"><x-icon name="sparkles" /></span>
            <div class="store-chat-heading"><strong id="store-chat-title">Shopping assistant</strong><small>AI chat powered by Gemini</small></div>
            <button type="button" class="store-chat-control" aria-label="New conversation" title="New conversation" data-chat-new><x-icon name="square-pen" /></button>
            <button type="button" class="store-chat-control" aria-label="Close chat" data-chat-close><x-icon name="x" /></button>
        </header>
        <div class="store-chat-history" role="log" aria-label="Conversation" data-chat-history>
            <div class="store-chat-welcome" data-chat-welcome>
                <p class="store-chat-welcome-title">What are you looking for?</p>
                <p>Tell me what you need. I can help you compare products, check prices and stock, or book a repair.</p>
                <div class="store-chat-tools">
                    <button type="button" data-chat-example="I need a laptop for work or school."><x-icon name="laptop" /> Find a laptop</button>
                    <button type="button" data-chat-example="Which products are in stock?"><x-icon name="package" /> Check stock</button>
                    <button type="button" data-chat-example="How do I book a workshop repair?"><x-icon name="wrench" /> Book a repair</button>
                </div>
            </div>
        </div>
        <div class="store-chat-composer">
            <form class="store-chat-form" method="post" action="{{ route('store.chat') }}" data-chat-form>
                @csrf
                <label class="sr-only" for="store-chat-message">Your message</label>
                <textarea id="store-chat-message" name="message" maxlength="600" rows="1" placeholder="Ask about a product or repair" required aria-describedby="store-chat-privacy"></textarea>
                <button class="btn btn-primary store-chat-send" type="submit"><x-icon name="send" /> <span>Send</span></button>
            </form>
            <p class="store-chat-note" id="store-chat-privacy">The store saves these chats and Gemini processes messages. Keep personal and payment details out of chat.</p>
            <div class="store-chat-contact">
                <a href="{{ route('contact') }}">Contact the store</a>
                @if($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"><x-icon name="message-circle" /> WhatsApp</a>@endif
            </div>
        </div>
    </section>
</div>
