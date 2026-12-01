@extends('admin.common.layout')

@section('content')
@include('admin.common.flash')

{{-- Welcome --}}
<div class="mb-3">
    <h1 class="admin-page-title mb-1">Welcome back, {{ auth()->user()->name }}</h1>
    <p class="text-muted small mb-0">{{ now()->format('l, d F Y') }} &mdash; {{ config('app.name', '') }} Admin Panel</p>
</div>

{{-- Registrations --}}
<div class="card admin-panel-card mb-3">
    <div class="card-header admin-panel-card-header d-flex align-items-center justify-content-between py-2">
        <h2 class="dash-section-title">Registrations</h2>
        <a href="{{ route('registration.index') }}" class="small text-decoration-none">View all</a>
    </div>
    @include('admin.registration._stats', ['counts' => $registrationCounts])
</div>

{{-- Abstracts --}}
<div class="card admin-panel-card mb-4">
    <div class="card-header admin-panel-card-header d-flex align-items-center justify-content-between py-2">
        <h2 class="dash-section-title">Abstracts</h2>
        <a href="{{ route('abstract.index') }}" class="small text-decoration-none">View all</a>
    </div>
    <div class="dash-stats">
        <a href="{{ route('abstract.index') }}" class="dash-stat dash-stat-all">
            <span class="dash-stat-value">{{ number_format($totalAbstracts) }}</span>
            <span class="dash-stat-label">Total Abstract Submissions</span>
        </a>
    </div>
</div>

@endsection
