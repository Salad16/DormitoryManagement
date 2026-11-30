@extends('layouts.app')
@section('title', $room->label())
@section('content')
<h3>{{ $room->label() }} <small class="text-muted">{{ ucfirst($room->type) }} · Floor {{ $room->floor }}</small></h3>
@if ($room->image_path)<img src="{{ asset('storage/' . $room->image_path) }}" alt="Room {{ $room->room_number }}" class="rounded border mb-3" style="max-width: 100%; max-height: 320px; object-fit: cover">@endif
@if ($room->amenities)<p><strong>Amenities:</strong> {{ $room->amenities }}</p>@endif
@if ($room->notes)<p><strong>Notes:</strong> {{ $room->notes }}</p>@endif
<p>Beds: <strong>{{ $room->occupants }} / {{ $room->capacity }}</strong> · Rate: <strong>{{ $room->rate()->format() }}</strong> / month · Status: {{ ucfirst($room->status) }}</p>
<div class="card"><div class="card-header">Lease history</div><div class="table-responsive"><table class="table mb-0">
<thead><tr><th>Tenant</th><th>Start</th><th>End</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($room->leases as $l)<tr><td>{{ $l->tenant->fullName() }}</td><td>{{ $l->start_date->format('M d, Y') }}</td><td>{{ $l->end_date->format('M d, Y') }}</td><td><span class="badge bg-{{ $l->status->badge() }}">{{ $l->status->label() }}</span></td><td><a href="{{ route('leases.show', $l) }}">View</a></td></tr>
@empty<tr><td colspan="5" class="text-muted text-center py-3">No leases yet.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
