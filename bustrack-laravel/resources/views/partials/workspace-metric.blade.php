<article class="metric workspace-metric">
    <div class="metric-heading"><span aria-hidden="true" class="metric-symbol">{{ $symbol }}</span><span>{{ __($label) }}</span></div>
    <div class="metric-body">
        <div>
            <strong @isset($hook) data-{{ $hook }} @endisset>{{ $value }}</strong>
            @isset($detail)<small class="metric-detail">{{ $detail }}</small>@endisset
            @isset($detailHook)<small class="metric-detail" data-{{ $detailHook }} hidden></small>@endisset
        </div>
        @isset($series)
            @php($peak = max(1, max($series)))
            <div class="metric-chart" aria-label="{{ __('Last 7 days') }}" role="img">
                @foreach($series as $day => $count)
                    <i style="--bar: {{ max(5, ceil($count * 100 / $peak)) }}%" title="{{ $day }} · {{ $count }}"></i>
                @endforeach
            </div>
        @endisset
    </div>
</article>
