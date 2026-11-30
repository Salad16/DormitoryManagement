@extends($print ? 'layouts.print' : 'layouts.app')
@section('title', $report->title())
@section('content')
<h3>{{ $report->title() }}</h3>
<p class="text-muted">{{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }}</p>
@unless ($print)
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><label class="form-label small">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
    <div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary">Apply</button><a class="btn btn-outline-secondary" target="_blank" href="{{ route('reports.show', ['key' => $report->key(), 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'print' => 1]) }}"><i class="bi bi-printer"></i> Printable view</a></div>
</form>
@endunless
<div class="card mb-3"><div class="card-body"><div class="row">@foreach ($summary as $label => $value)<div class="col-md-4 mb-2"><div class="text-muted small">{{ trim($label) }}</div><div class="fw-semibold">{{ $value }}</div></div>@endforeach</div></div></div>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0">
<thead><tr>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr></thead><tbody>
@forelse ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($columns) }}" class="text-center text-muted py-3">No data for this period.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
