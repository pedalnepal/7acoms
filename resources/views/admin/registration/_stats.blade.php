{{--
    Registration counts: all, then by payment status. Each card opens the matching list.
    $counts       from Registration::paymentStatusCounts()
    $activeStatus the list's current status filter ('' for all); omit to highlight nothing.
--}}
@php
    $activeStatus = $activeStatus ?? null;
    $registrationStats = [
        ''        => ['label' => 'Total Registrations',   'count' => 'all',     'icon' => 'fa-user-plus'],
        'paid'    => ['label' => 'Paid Registrations',    'count' => 'paid',    'icon' => 'fa-circle-check'],
        'pending' => ['label' => 'Pending Registrations', 'count' => 'pending', 'icon' => 'fa-clock'],
        'failed'  => ['label' => 'Failed Registrations',  'count' => 'failed',  'icon' => 'fa-circle-xmark'],
        'unpaid'  => ['label' => 'Unpaid Registrations',  'count' => 'unpaid',  'icon' => 'fa-hourglass-half'],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach($registrationStats as $filter => $stat)
        <div class="col-sm-6 col-lg-4 col-xl">
            <a href="{{ route('registration.index', $filter === '' ? [] : ['status' => $filter]) }}"
               class="dashboard-stat-link h-100"
               @if($activeStatus === $filter) aria-current="page" @endif>
                <div class="card admin-panel-card dashboard-stat-card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="dashboard-stat-icon"><i class="fa-solid {{ $stat['icon'] }}"></i></div>
                        <div>
                            <div class="dashboard-stat-value">{{ number_format($counts[$stat['count']]) }}</div>
                            <div class="dashboard-stat-label">{{ $stat['label'] }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>
