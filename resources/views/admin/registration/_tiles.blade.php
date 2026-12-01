{{--
    Count tiles above the registration list; each one is also a status filter.
    $counts       from Registration::paymentStatusCounts()
    $activeStatus the list's current status filter ('' for all)
--}}
@php
    $tiles = [
        ''        => ['label' => 'All',     'count' => 'all'],
        'paid'    => ['label' => 'Paid',    'count' => 'paid'],
        'pending' => ['label' => 'Pending', 'count' => 'pending'],
        'failed'  => ['label' => 'Failed',  'count' => 'failed'],
        'unpaid'  => ['label' => 'Unpaid',  'count' => 'unpaid'],
    ];
@endphp
<nav class="reg-tiles" aria-label="Registrations by payment status">
    @foreach($tiles as $filter => $tile)
        <a href="{{ route('registration.index', $filter === '' ? [] : ['status' => $filter]) }}"
           class="reg-tile reg-tile-{{ $tile['count'] }}"
           @if($activeStatus === $filter) aria-current="page" @endif>
            <span class="reg-tile-label">{{ $tile['label'] }}</span>
            <span class="reg-tile-value">{{ number_format($counts[$tile['count']]) }}</span>
        </a>
    @endforeach
</nav>
