@php($total = array_sum(array_column($segments, 'value')))
<article class="panel overview-chart" data-overview-topic="{{ $topic }}">
    <div class="overview-card-header"><h2>{{ __($title) }}</h2><a href="{{ route('admin.page', $link) }}" aria-label="{{ __($linkLabel) }}">↗</a></div>
    <div class="overview-chart-header"><strong>{{ $total }}</strong><small>{{ __($context) }}</small></div>
    <div class="overview-stacked" aria-hidden="true">
        @foreach($segments as $segment)
            @if($segment['value'])<span data-tone="{{ $segment['tone'] }}" style="--segment:{{ $segment['value'] }}"></span>@endif
        @endforeach
    </div>
    <ul class="overview-key">
        @foreach($segments as $segment)
            <li><span class="overview-swatch" data-tone="{{ $segment['tone'] }}" aria-hidden="true"></span>{{ __($segment['label']) }} <strong>{{ $segment['value'] }}</strong></li>
        @endforeach
    </ul>
</article>
