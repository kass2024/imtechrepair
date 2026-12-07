@extends('layouts.owner')
@section('title', 'Shop chat')
@section('primary')
    <a class="btn btn-outline" href="{{ route('owner.chats') }}"><x-icon name="arrow-left" /> All shop chats</a>
@endsection
@section('content')
<div class="stack-lg">
    <section class="panel actions justify-between">
        <div>
            <h2>{{ $conversation->subject }}</h2>
            <p class="muted">Started {{ $conversation->created_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</p>
        </div>
        <form method="post" action="{{ route('owner.chats.review', $conversation) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="reviewed" value="{{ $conversation->reviewed_at ? 0 : 1 }}">
            <button class="btn {{ $conversation->reviewed_at ? 'btn-outline' : 'btn-primary' }}">{{ $conversation->reviewed_at ? 'Mark as new' : 'Mark reviewed' }}</button>
        </form>
    </section>
    <section class="panel stack" aria-labelledby="chat-transcript-title">
        <h2 id="chat-transcript-title">Transcript</h2>
        @foreach($turns as $turn)
            <article class="owner-chat-turn">
                <div class="owner-chat-message">
                    <div class="actions justify-between"><strong>Customer</strong><time class="muted" datetime="{{ $turn->created_at->toIso8601String() }}">{{ $turn->created_at->timezone(config('store.timezone'))->format('j M, H:i') }}</time></div>
                    <p>{{ $turn->customer_message }}</p>
                </div>
                <div class="owner-chat-message owner-chat-assistant">
                    <div class="actions justify-between"><strong>Shopping assistant</strong>
                        @if($turn->status === 'fallback')<span class="tag">Store information</span>@endif
                    </div>
                    <p>{{ $turn->assistant_reply ?? 'No reply was recorded for this message.' }}</p>
                    @if($turn->products)
                        <ul class="owner-chat-recommendations">
                            @foreach($turn->products as $product)
                                <li>{{ $product['name'] }} · {{ $product['price'] }} · {{ $product['availability'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </article>
        @endforeach
        {{ $turns->links() }}
    </section>
</div>
@endsection
