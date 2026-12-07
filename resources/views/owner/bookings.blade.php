@extends('layouts.owner')
@section('title','Bookings')
@section('content')
<section class="panel stack"><div class="table-wrap"><table><thead><tr><th>Reference</th><th>Service</th><th>Customer</th><th>Status</th><th>Requested time</th></tr></thead><tbody>
@forelse($bookings as $booking)<tr><td><a class="text-link" href="{{ route('owner.bookings.edit',$booking) }}">{{ $booking->reference }}</a></td><td>{{ $booking->service->name }}</td><td>{{ $booking->name }}</td><td><x-status :value="$booking->status" /></td><td>{{ $booking->preferred_at?->timezone(config('store.timezone'))->format('j M Y H:i') ?? 'By arrangement' }}</td></tr>
@empty<tr><td colspan="5">No booking requests yet.</td></tr>@endforelse
</tbody></table></div>{{ $bookings->links() }}</section>
@endsection
