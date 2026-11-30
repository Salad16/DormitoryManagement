@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<h3 class="mb-3">Reports</h3>
<div class="row g-3">
@foreach ($reports as $key => $report)
    <div class="col-md-6"><div class="card h-100"><div class="card-body"><h5>{{ $report->title() }}</h5><a class="btn btn-primary" href="{{ route('reports.show', $key) }}">Open report</a></div></div></div>
@endforeach
</div>
@endsection
