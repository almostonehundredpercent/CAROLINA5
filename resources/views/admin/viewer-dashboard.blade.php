@extends('layouts.admin')

@section('pageTitle')
Overview
@endsection
@section('documentTitle')
Overview · Carolina
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-viewer-dashboard-inline-1.css') }}?v={{ filemtime(public_path('css/admin-viewer-dashboard-inline-1.css')) }}">
@endpush

@section('content')
<x-admin.page-header class="admin-topbar"><div><p class="admin-kicker">READ-ONLY OVERVIEW</p><h1>Operations overview</h1><p class="admin-subtitle">Room availability and operations only. Guest and financial information is not shown to this role.</p></div></x-admin.page-header><section class="viewer-summary"><article><small>Available rooms</small><strong>{{ $rooms->where('display_status','available')->count() }}</strong></article><article><small>Occupied rooms</small><strong>{{ $rooms->where('display_status','occupied')->count() }}</strong></article><article><small>Cleaning / maintenance</small><strong>{{ $rooms->whereIn('display_status',['cleaning','maintenance'])->count() }}</strong></article></section><section class="panel"><div class="panel-heading"><div><p class="admin-kicker">ROOM STATUS</p><h2>Current operations</h2></div></div><div class="room-legend">@foreach($rooms as $room)<span class="{{ $room->display_status }}">{{ $room->name }} · {{ ucfirst($room->display_status) }}</span>@endforeach</div></section>
@endsection
