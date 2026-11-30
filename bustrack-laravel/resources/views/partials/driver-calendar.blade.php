@php
    $firstCell = $month->copy()->startOfWeek();
    $days = $firstCell->diffInDays($month->copy()->endOfMonth()->endOfWeek()->startOfDay()) + 1;
    $today = today()->toDateString();
@endphp
<section class="panel driver-calendar">
    <div class="panel-heading">
        <h2>{{ __('Calendar') }}</h2>
        <a class="dashboard-shortcut" href="#driver-schedule" aria-label="{{ __('Upcoming departures') }}">↗</a>
    </div>
    <p class="calendar-month">{{ $month->locale(app()->getLocale())->translatedFormat('F Y') }}</p>
    <div class="calendar-grid">
        @for($i = 0; $i < 7; $i++)
            <span class="calendar-weekday">{{ $firstCell->copy()->addDays($i)->locale(app()->getLocale())->translatedFormat('D') }}</span>
        @endfor
        @for($i = 0; $i < $days; $i++)
            @php
                $date = $firstCell->copy()->addDays($i);
                $key = $date->toDateString();
                $count = $calendarDates[$key] ?? 0;
            @endphp
            <time datetime="{{ $key }}" title="{{ $key }} · {{ $count }} {{ __('departures') }}"
                @class(['calendar-day', 'outside-month' => $date->month !== $month->month, 'with-schedule' => $count, 'today' => $key === $today])>{{ $date->day }}</time>
        @endfor
    </div>
</section>
