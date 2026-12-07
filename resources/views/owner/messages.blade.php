@extends('layouts.owner')
@section('title','Messages')
@section('content')
<section class="panel stack"><div class="table-wrap"><table><thead><tr><th>Subject</th><th>From</th><th>Status</th><th>Received</th></tr></thead><tbody>
@forelse($messages as $message)<tr><td><a class="text-link" href="{{ route('owner.messages.edit',$message) }}">{{ $message->subject }}</a></td><td>{{ $message->name }}</td><td>{{ $message->resolved_at ? 'Resolved' : 'Open' }}</td><td>{{ $message->created_at->timezone(config('store.timezone'))->format('j M Y, H:i') }}</td></tr>
@empty<tr><td colspan="4">No enquiries yet.</td></tr>@endforelse</tbody></table></div>{{ $messages->links() }}</section>
@endsection
