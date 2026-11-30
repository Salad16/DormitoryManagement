@extends('layouts.app')
@section('title', 'Reserve a room')
@section('content')
<h3 class="mb-1">Reserve a room</h3>
@if (request()->filled('room_id'))
    <p class="text-muted">Review your selected room and send a reservation request to the dorm office.</p>

    @if (! $canReserve)
        <div class="alert alert-info">You already have a pending or active room request, so you cannot send another reservation right now.</div>
    @endif

    <form method="POST" action="{{ route('portal.reserve.store') }}" class="card card-body">
        @csrf
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">Are you a student or an employee?</label>
                <div class="d-flex gap-3 flex-wrap">
                    @foreach ($types as $t)
                        <label class="border rounded-3 px-4 py-2 d-flex align-items-center gap-2" style="min-width:160px;cursor:pointer" for="type-{{ $t->value }}">
                            <input class="form-check-input mt-0" type="radio" name="occupant_type" id="type-{{ $t->value }}" value="{{ $t->value }}"
                                   data-id-label="{{ $t->idLabel() }}" data-aff-label="{{ $t->affiliationLabel() }}"
                                   @checked(old('occupant_type') === $t->value) required>
                            <span class="fw-semibold">{{ $t->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="col-md-6"><label class="form-label" id="idLabel">Student number / Employee ID</label><input name="id_number" class="form-control" value="{{ old('id_number', $tenant->student_no) }}" required></div>
            <div class="col-md-6"><label class="form-label" id="affLabel">School / program or Work</label><input name="affiliation" class="form-control" value="{{ old('affiliation') }}"></div>
            <div class="col-md-6"><label class="form-label">Room</label>
                <select name="room_id" class="form-select" required><option value="">Choose a room...</option>
                    @foreach ($rooms as $r)<option value="{{ $r->id }}" @selected(old('room_id', request('room_id')) == $r->id)>{{ $r->label() }} · {{ ucfirst($r->type) }} · {{ $r->freeBeds() }} free bed(s) · {{ $r->rate()->format() }}/month</option>@endforeach
                </select>
                @if ($rooms->isEmpty())<div class="form-text text-danger">No rooms with free beds right now. Please check back later.</div>@endif
            </div>
            <div class="col-md-3"><label class="form-label">Move-in date</label><input type="date" name="start_date" min="{{ now()->toDateString() }}" class="form-control" value="{{ old('start_date', now()->addDays(7)->toDateString()) }}" required></div>
            <div class="col-md-3"><label class="form-label">Until</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', now()->addMonths(5)->toDateString()) }}" required></div>
            <div class="col-12"><label class="form-label">Message to the dorm office <small class="text-muted">(optional)</small></label><textarea name="message" rows="2" maxlength="1000" class="form-control">{{ old('message') }}</textarea></div>
        </div>
        <div class="mt-3 d-flex gap-2">
            @if ($canReserve)
                <button class="btn btn-primary">Send request</button>
            @else
                <button class="btn btn-primary" disabled>Send request</button>
            @endif
            <a href="{{ route('portal.reserve.create') }}" class="btn btn-link">Back to rooms</a>
        </div>
    </form>
    <script>
        document.querySelectorAll('input[name=occupant_type]').forEach(function (radio) {
            function apply() {
                if (radio.checked) {
                    document.getElementById('idLabel').textContent = radio.dataset.idLabel;
                    document.getElementById('affLabel').textContent = radio.dataset.affLabel;
                }
            }
            radio.addEventListener('change', apply);
            apply();
        });
    </script>
@else
    <p class="text-muted">Choose a room to see the reservation form. Staff will review your request.</p>
    @if ($rooms->isNotEmpty())
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            @foreach ($rooms as $r)
                <div class="col">
                    <article class="card h-100 overflow-hidden">
                        @if ($r->building->image_path)
                            <img src="{{ asset('storage/' . $r->building->image_path) }}" alt="{{ $r->building->name }}" class="card-img-top" style="height: 165px; object-fit: cover">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light text-muted" role="img" aria-label="No building picture added" style="height: 165px"><i class="bi bi-door-open" style="font-size: 3rem"></i></div>
                        @endif
                        <div class="card-body d-flex flex-column">
                            <div class="small text-muted">{{ $r->building->name }} · Floor {{ $r->floor }}</div>
                            <h5 class="card-title mt-1 mb-3">Room {{ $r->room_number }}</h5>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge text-bg-light border fw-normal">{{ ucfirst($r->type) }}</span>
                                <span class="badge text-bg-light border fw-normal">{{ $r->capacity }} {{ \Illuminate\Support\Str::plural('bed', $r->capacity) }}</span>
                                <span class="badge text-bg-success">{{ $r->freeBeds() }} free</span>
                            </div>
                            <div class="small fw-semibold mb-1">Amenities</div>
                            <p class="small text-muted mb-3">{{ $r->amenities ?: 'Amenities have not been listed yet. Please ask the dorm office.' }}</p>
                            <div class="d-flex align-items-center justify-content-between gap-2 mt-auto pt-2">
                                <div><span class="fw-semibold">{{ $r->rate()->format() }}</span><span class="small text-muted"> / month</span></div>
                                <a href="{{ route('portal.reserve.create', ['room_id' => $r->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-calendar2-plus me-1"></i>Reserve room</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @else
        <div class="card"><div class="card-body text-center text-muted">No rooms with free beds are available right now. Please check again later.</div></div>
    @endif
@endif
@endsection
