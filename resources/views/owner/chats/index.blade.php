@extends('layouts.owner')
@section('title', 'Shop chats')
@section('subtitle', 'Review saved conversations between customers and the shopping assistant.')
@section('content')
<section class="panel stack">
    <form class="actions owner-filters" method="get" action="{{ route('owner.chats') }}">
        <x-field label="Search transcript" name="q" type="search" :value="$term" maxlength="100" />
        <div class="field">
            <label for="chat-status">Status</label>
            <select id="chat-status" name="status">
                <option value="">All chats</option>
                <option value="new" @selected($status === 'new')>New</option>
                <option value="reviewed" @selected($status === 'reviewed')>Reviewed</option>
            </select>
        </div>
        <button class="btn btn-outline">Apply filters</button>
        @if($term || $status)<a class="text-link" href="{{ route('owner.chats') }}">Clear filters</a>@endif
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Conversation</th><th>Status</th><th>Customer messages</th><th>Last activity</th></tr></thead>
            <tbody>
                @forelse($conversations as $conversation)
                    <tr>
                        <td><a class="text-link" href="{{ route('owner.chats.show', $conversation) }}">{{ $conversation->subject }}</a></td>
                        <td><span class="tag {{ $conversation->reviewed_at ? 'tag-green' : '' }}">{{ $conversation->reviewed_at ? 'Reviewed' : 'New' }}</span></td>
                        <td>{{ $conversation->turns_count }}</td>
                        <td>{{ $conversation->updated_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ $term || $status ? 'No chats match these filters.' : 'Customer chats will appear here as they are sent.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $conversations->links() }}
</section>
@endsection
