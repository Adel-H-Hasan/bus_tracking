<section class="campus-overview" data-campus-overview data-topic="all" aria-label="{{ __('Fleet, trips and student activity') }}">
    <div class="metrics overview-kpis">
        @foreach($metrics as $label => $value)
            @include('partials.workspace-metric', ['label' => $label, 'value' => $value, 'symbol' => ['▣', '⌖', '◇', '▱'][$loop->index % 4]])
        @endforeach
    </div>
    <div class="overview-controls">
        <div class="overview-filters" aria-label="{{ __('Chart groups') }}">
            @foreach(['all' => 'All charts', 'fleet' => 'Fleet', 'trips' => 'Trips', 'students' => 'Students & feedback'] as $key => $label)
                <button type="button" class="ghost small" data-chart-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ __($label) }}</button>
            @endforeach
        </div>
        <form class="overview-period" method="get" action="{{ route('admin.page', 'overview') }}">
            <label for="overview-days">{{ __('Chart period') }}</label>
            <select name="days" id="overview-days">
                <option value="7" @selected($overview['days'] === 7)>{{ __('Last :days days', ['days' => 7]) }}</option>
                <option value="30" @selected($overview['days'] === 30)>{{ __('Last :days days', ['days' => 30]) }}</option>
            </select>
            <button class="ghost small">{{ __('Apply') }}</button>
        </form>
    </div>
    <div class="overview-charts" id="overview-charts">
        @include('partials.overview-breakdown', ['topic' => 'fleet', 'title' => 'Fleet status', 'segments' => $overview['fleet'], 'context' => 'Registered buses', 'link' => 'live', 'linkLabel' => 'Live map'])
        <article class="panel overview-chart" data-overview-topic="fleet">
            <div class="overview-card-header"><h2>{{ __('Live seat occupancy') }}</h2><a href="{{ route('admin.page', 'live') }}" aria-label="{{ __('Live map') }}">↗</a></div>
            <div class="overview-occupancy">
                <div class="overview-ring" style="--occupancy:{{ $overview['occupancy'] ?? 0 }}" @if($overview['occupancy'] !== null) role="img" aria-label="{{ __('Occupancy: :percent%', ['percent' => $overview['occupancy']]) }}" @else aria-hidden="true" @endif>
                    <strong>{{ $overview['occupancy'] !== null ? $overview['occupancy'].'%' : '—' }}</strong>
                </div>
                <div>
                    <p>{{ $overview['seats'] ? __(':riders of :seats seats occupied', ['riders' => $overview['riders'], 'seats' => $overview['seats']]) : __('No active buses') }}</p>
                    @if($overview['seats'])<small>{{ __(':seats seats available now', ['seats' => max(0, $overview['seats'] - $overview['riders'])]) }}</small>@endif
                </div>
            </div>
        </article>
        @include('partials.overview-bars', ['field' => 'trips', 'title' => 'Completed trips', 'series' => $overview['series']])
        @include('partials.overview-bars', ['field' => 'boardings', 'title' => 'Boardings on completed trips', 'series' => $overview['series']])
        @include('partials.overview-breakdown', ['topic' => 'students', 'title' => 'Student pass coverage', 'segments' => $overview['passes'], 'context' => 'Enabled students', 'link' => 'passes', 'linkLabel' => 'Student passes'])
        @include('partials.overview-breakdown', ['topic' => 'students', 'title' => 'Feedback reviewed', 'segments' => $overview['feedback'], 'context' => 'In selected period', 'link' => 'feedback', 'linkLabel' => 'Feedback & AI'])
    </div>
</section>
