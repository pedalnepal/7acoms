@extends('admin.common.layout')

@section('content')
@include('admin.common.flash')

{{-- Welcome --}}
<div class="card dash-card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="admin-welcome-avatar">
                <span>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            </div>
            <div>
                <h1 class="admin-page-title mb-1">Welcome back, {{ auth()->user()->name }}</h1>
                <p class="text-muted mb-0">{{ now()->format('l, d F Y') }} &mdash; {{ config('app.name', '') }} Admin Panel</p>
            </div>
        </div>
    </div>
</div>

{{-- Registrations: all, then by payment status. Each card opens the matching list. --}}
@php
    $registrationStats = [
        ['label' => 'Total Registrations',   'value' => $totalRegistrations,   'icon' => 'fa-user-plus',            'query' => []],
        ['label' => 'Paid Registrations',    'value' => $paidRegistrations,    'icon' => 'fa-circle-check',         'query' => ['status' => 'paid']],
        ['label' => 'Pending Registrations', 'value' => $pendingRegistrations, 'icon' => 'fa-clock',                'query' => ['status' => 'pending']],
        ['label' => 'Failed Registrations',  'value' => $failedRegistrations,  'icon' => 'fa-circle-xmark',         'query' => ['status' => 'failed']],
        ['label' => 'Unpaid Registrations',  'value' => $unpaidRegistrations,  'icon' => 'fa-hourglass-half',       'query' => ['status' => 'unpaid']],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach($registrationStats as $stat)
        <div class="col-sm-6 col-lg-4 col-xl">
            <a href="{{ route('registration.index', $stat['query']) }}" class="dashboard-stat-link h-100">
                <div class="card admin-panel-card dashboard-stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="dashboard-stat-icon"><i class="fa-solid {{ $stat['icon'] }}"></i></div>
                        <div>
                            <div class="dashboard-stat-value">{{ number_format($stat['value']) }}</div>
                            <div class="dashboard-stat-label">{{ $stat['label'] }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

{{-- Abstracts --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a href="{{ route('abstract.index') }}" class="dashboard-stat-link">
            <div class="card admin-panel-card dashboard-stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="dashboard-stat-icon"><i class="fa-solid fa-file-lines"></i></div>
                    <div>
                        <div class="dashboard-stat-value">{{ number_format($totalAbstracts) }}</div>
                        <div class="dashboard-stat-label">Total Abstract Submissions</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

@endsection
