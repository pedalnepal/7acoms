{{--
    Dashboard registration counts: all, then by payment status. Each one opens the matching list.
    $counts from Registration::paymentStatusCounts()
--}}
@php
    $registrationStats = [
        ''        => ['label' => 'Total Registrations', 'count' => 'all'],
        'paid'    => ['label' => 'Paid',                'count' => 'paid'],
        'pending' => ['label' => 'Pending',             'count' => 'pending'],
        'failed'  => ['label' => 'Failed',              'count' => 'failed'],
        'unpaid'  => ['label' => 'Unpaid',              'count' => 'unpaid'],
    ];
@endphp
<div class="dash-stats">
    @foreach($registrationStats as $filter => $stat)
        <a href="{{ route('registration.index', $filter === '' ? [] : ['status' => $filter]) }}"
           class="dash-stat dash-stat-{{ $stat['count'] }}">
            <span class="dash-stat-value">{{ number_format($counts[$stat['count']]) }}</span>
            <span class="dash-stat-label">{{ $stat['label'] }}</span>
        </a>
    @endforeach
</div>
