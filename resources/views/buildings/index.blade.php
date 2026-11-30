@extends('layouts.app')
@section('title', 'Buildings')
@section('content')
<div class="d-flex justify-content-between mb-3"><h3>Buildings</h3>@can('manage-master-data')<a href="{{ route('buildings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New building</a>@endcan</div>
<form class="row g-2 mb-3" method="GET"><div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search building"></div><div class="col-md-2"><button class="btn btn-outline-secondary w-100">Search</button></div></form>
<div class="row g-3">
@forelse ($buildings as $b)
    <div class="col-12">
        <article class="card overflow-hidden h-100">
            <div class="row g-0 h-100">
                <div class="col-md-4 col-lg-3">
                    @if ($b->image_path)
                        <img src="{{ asset('storage/' . $b->image_path) }}" alt="{{ $b->name }}" class="w-100 h-100" style="min-height: 220px; object-fit: cover">
                    @else
                        <div class="d-flex align-items-center justify-content-center bg-light text-muted h-100" role="img" aria-label="No picture added" style="min-height: 220px"><i class="bi bi-buildings" style="font-size: 4rem"></i></div>
                    @endif
                </div>
                <div class="col-md-8 col-lg-9">
                    <div class="card-body h-100 d-flex flex-column p-4">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div>
                                <h4 class="card-title mb-1"><a href="{{ route('rooms.index', ['building_id' => $b->id]) }}" class="text-decoration-none">{{ $b->name }}</a></h4>
                                <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $b->address ?: 'No address added' }}</div>
                            </div>
                            @can('manage-master-data')
                                <div class="d-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('buildings.edit', $b) }}">Edit</a>
                                    <form method="POST" action="{{ route('buildings.destroy', $b) }}" onsubmit="return confirm('Delete this building?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                                </div>
                            @endcan
                        </div>
                        <p class="text-muted mt-3 mb-3">{{ $b->description ?: 'No description added.' }}</p>
                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <span class="badge text-bg-light border fw-normal py-2 px-3"><i class="bi bi-layers me-1"></i>{{ $b->floors }} {{ \Illuminate\Support\Str::plural('floor', $b->floors) }}</span>
                            <a href="{{ route('rooms.index', ['building_id' => $b->id]) }}" class="badge text-bg-light border text-decoration-none fw-normal py-2 px-3"><i class="bi bi-door-open me-1"></i>{{ $b->rooms_count }} {{ \Illuminate\Support\Str::plural('room', $b->rooms_count) }} · View rooms</a>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    </div>
@empty
    <div class="col-12"><div class="card text-center text-muted py-4">No buildings found.</div></div>
@endforelse
</div>
<div class="mt-3">{{ $buildings->links() }}</div>
@endsection
