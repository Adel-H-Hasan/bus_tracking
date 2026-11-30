@include('partials.list-search', ['placeholder' => 'Search buses', 'live' => true, 'stopOptions' => $stopOptions ?? null])
<div data-bus-list class="bus-list"></div>
@include('partials.live-pages', ['name' => 'bus', 'label' => __('Buses')])
