@extends('layout')
@section('title', __($sections[$section]))
@if($section === 'overview')
    @push('styles')
        <link rel="stylesheet" href="{{ asset('overview.css') }}">
    @endpush
@endif
@section('subtitle')
@if($section === 'drivers')<p>{{ __('Driver performance over the last 30 days') }}</p>@endif
@if($section === 'overview')<p>{{ __('Fleet, trips and student activity') }}</p>@endif
@endsection
@section('content')
@if($section === 'overview')
    @include('partials.campus-overview')
@elseif($section === 'live')
    @include('partials.tracking', ['mode'=>'admin'])
@elseif(in_array($section, ['buses','routes','schedules','semesters']))
    @php
        $labels = ['buses'=>['Bus','Route','Driver','Capacity'], 'routes'=>['Route','Stops'], 'schedules'=>['Trip label','Bus','Departure time'], 'semesters'=>['Semester','Starts on','Ends on','Student price']];
        $properties = ['buses'=>['name','route_name','driver_name','capacity'], 'routes'=>['name','stops'], 'schedules'=>['label','bus_name','starts_at'], 'semesters'=>['name','starts_on','ends_on','price_fils']];
        $new = ['buses'=>'Add bus','routes'=>'Add route','schedules'=>'Add scheduled trip','semesters'=>'Add semester'];
    @endphp
    <div class="columns with-form">
        <section class="panel">
            <h2>{{ __($sections[$section]) }}</h2>
            @include('partials.list-search', ['placeholder' => $section === 'schedules' ? 'Search trip or bus' : 'Search by name'])
            <div class="table-wrap responsive-list"><table role="table">
                <thead><tr>@foreach($labels[$section] as $label)<th>{{ __($label) }}</th>@endforeach<th>{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($properties[$section] as $key)
                                <td data-label="{{ __($labels[$section][$loop->index]) }}">{{ match($key) { 'stops' => count(json_decode($row->stops, true)), 'price_fils' => number_format($row->price_fils / 1000, 3).' JOD', default => $row->$key ?? '—' } }}</td>
                            @endforeach
                            <td class="list-actions"><a class="button ghost small" href="{{ route('admin.edit', [$section, $row->id]) }}">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty <tr><td colspan="5">{{ __('No records yet.') }}</td></tr>@endforelse
                </tbody>
            </table></div>
            {{ $rows->links('pagination') }}
        </section>
        <section class="panel"><h2>{{ __($new[$section]) }}</h2>@include('partials.admin-form', ['submit'=>$new[$section]])</section>
    </div>
@elseif(in_array($section, ['drivers','students','settings']))
    <div class="columns with-form">
        <section class="panel">
            <h2>{{ __($section === 'settings' ? 'University administrators' : $sections[$section]) }}</h2>
            @include('partials.list-search', ['placeholder' => 'Search name or email'])
            <div class="table-wrap responsive-list"><table role="table">
                <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Contact') }}</th>
                @if($section === 'drivers')
                        @foreach(['Bus','Trips started','Completed','Boardings','Pickups served','On-time departures'] as $label)<th>{{ __($label) }}</th>@endforeach
                    @endif
                    <th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr>
                        <td>{{ $row->name }}</td><td data-label="{{ __('Contact') }}"><bdi>{{ $row->email }}</bdi>@if($row->phone)<br><a href="tel:{{ $row->phone }}"><bdi dir="ltr">{{ $row->phone }}</bdi></a>@endif</td>
                    @if($section === 'drivers')
                            <td data-label="{{ __('Bus') }}">{{ $row->bus_name ?? '—' }}</td>
                            <td data-label="{{ __('Trips started') }}">{{ $row->started ?? 0 }}</td>
                            <td data-label="{{ __('Completed') }}">{{ $row->completed ?? 0 }}</td>
                            <td data-label="{{ __('Boardings') }}">{{ $row->riders ?? 0 }}</td>
                            <td data-label="{{ __('Pickups served') }}">{{ $row->pickups ?? 0 }}</td>
                            <td data-label="{{ __('On-time departures') }}">{{ $row->scheduled ? round(100 * $row->on_time / $row->scheduled).'%' : '—' }}</td>
                        @endif
                        <td data-label="{{ __('Status') }}">@include('partials.list-status', ['state' => $row->enabled ? 'active' : 'offline', 'label' => $row->enabled ? 'Enabled' : 'Disabled'])</td>
                        <td class="list-actions">@if($row->id !== auth()->id())<form method="post" action="{{ route('admin.account', $row->id) }}">@csrf<input type="hidden" name="enabled" value="{{ $row->enabled ? 0 : 1 }}"><button class="ghost small">{{ __($row->enabled ? 'Disable' : 'Enable') }}</button></form>@endif</td>
                    </tr>
                    @empty <tr><td colspan="10">{{ __('No records yet.') }}</td></tr>@endforelse
                </tbody>
            </table></div>
            {{ $rows->links('pagination') }}
        @if($section === 'drivers')<p class="muted">{{ __('On-time rate uses trips linked to a schedule. Demo trips are excluded.') }}</p>@endif
        </section>
        @include('partials.invites', ['role'=>match($section) { 'drivers'=>'driver', 'students'=>'student', default=>'admin' }])
    </div>
    @if($section === 'settings')
        @include('partials.weather-settings')
        <section class="panel narrow"><h2>{{ __('University details') }}</h2>
            <form class="stack" method="post" action="{{ route('admin.save', 'settings') }}">@csrf
                <label>{{ __('University name') }}<input name="name" required value="{{ old('name', $university->name) }}"></label>
                <button>{{ __('Save changes') }}</button>
            </form>
        </section>
    @endif
@elseif($section === 'passes')
    <div class="metrics">
        <article class="metric"><span>{{ __('Active subscribers') }}</span><strong>{{ $active }} / {{ $plan->student_limit }}</strong></article>
        <article class="metric"><span>{{ __('Collected student payments') }}</span><strong>{{ number_format($revenue / 1000, 3) }} <small>JOD</small></strong></article>
    </div>
    <div class="columns with-form">
        <section class="panel"><h2>{{ __('Student passes') }}</h2>
            <div class="table-wrap responsive-list"><table role="table"><thead><tr><th>{{ __('Student') }}</th><th>{{ __('Semester') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                <tbody>@forelse($rows as $row)
                    @php($status = $row->status === 'active' && $row->ends_on < today()->toDateString() ? 'expired' : ($row->status === 'active' && substr($row->starts_on, 0, 10) > today()->toDateString() ? 'upcoming' : $row->status))
                    <tr><td>{{ $row->student }}</td><td data-label="{{ __('Semester') }}">{{ $row->semester }}</td><td data-label="{{ __('Status') }}">@include('partials.list-status', ['state' => $status, 'label' => ucfirst($status)])</td><td class="list-actions">
                    @if(in_array($status, ['active','upcoming']))<form method="post" action="{{ route('admin.revoke',$row->id) }}">@csrf<button class="ghost small">{{ __('Revoke') }}</button></form>@endif
                    </td></tr>
                @empty<tr><td colspan="4">{{ __('No records yet.') }}</td></tr>@endforelse</tbody>
            </table></div>
            {{ $rows->links('pagination') }}
        </section>
        <section class="panel"><h2>{{ __('Grant pass') }}</h2>
            <form method="post" action="{{ route('admin.grant') }}" class="stack">@csrf
                @include('partials.picker',['kind'=>'students','name'=>'student_id','label'=>'Student'])
                @include('partials.picker',['kind'=>'semesters','name'=>'semester_id','label'=>'Semester'])
                <button>{{ __('Grant pass') }}</button>
            </form>
            <hr>
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.import') }}" class="stack">@csrf
                <h3>{{ __('Import passes') }}</h3>
                @include('partials.picker',['kind'=>'semesters','name'=>'semester_id','label'=>'Semester'])
                <label>{{ __('CSV file with an email column') }}<input type="file" name="file" accept=".csv,text/csv,text/plain" required></label>
                <button class="ghost">{{ __('Import passes') }}</button>
            </form>
        </section>
    </div>
@elseif($section === 'feedback')
    <div class="columns with-form">
        <section class="panel">
            <h2>{{ __('Student feedback') }}</h2>
            <div class="list">
                @forelse($rows as $row)
                    <article class="feedback">
                        <p>{{ $row->body }}</p>
                        <div class="inline"><span class="pill @if($row->urgency === 'urgent') urgent @endif">{{ __(ucfirst($row->urgency ?? 'Pending')) }}</span>
                        @if($row->sentiment)<span class="pill">{{ __(ucfirst($row->sentiment)) }}</span>@endif
                            <small class="muted">{{ $row->bus_name }} · <bdi>{{ $row->created_at }}</bdi></small></div>
                        <form method="post" action="{{ route('admin.review', $row->id) }}" class="inline">@csrf
                            <label>{{ __('Category') }}<select name="category"><option value="">{{ __('Unclassified') }}</option>
                                @foreach(\App\Jobs\AnalyzeFeedback::CATEGORIES as $category)<option @selected($category === $row->category) value="{{ $category }}">{{ __(ucfirst($category)) }}</option>@endforeach
                            </select></label>
                            <button class="ghost">{{ __($row->reviewed_at ? 'Save category' : 'Mark reviewed') }}</button>
                        </form>
                    </article>
                @empty<p class="muted">{{ __('No feedback yet.') }}</p>@endforelse
            </div>
            {{ $rows->links('pagination') }}
        </section>
        <section class="panel">
            <h2>{{ __('AI summaries') }}</h2>
            <p class="muted">{{ __('Monthly AI requests') }} <bdi>{{ $usage->requests ?? 0 }} / {{ $plan->ai_limit }}</bdi></p>
        @if($plan->ai_limit)
                <form method="post" action="{{ route('admin.summary') }}">@csrf<button>{{ __('Summarize today') }}</button></form>
            @endif
            @forelse($summaries as $summary)
                <article class="feedback"><h3>{{ $summary->period }}</h3><p>{{ (json_decode($summary->body, true)[app()->getLocale()] ?? '') }}</p></article>
            @empty<p class="muted">{{ __('No summary available yet.') }}</p>@endforelse
            {{ $summaries->links('pagination') }}
        </section>
    </div>
@elseif($section === 'billing')
    <div class="metrics">
        <article class="metric"><span>{{ __('Plan') }}</span><strong>{{ $plan->name }}</strong></article>
        <article class="metric"><span>{{ __('Subscription status') }}</span><strong>{{ __(ucfirst($university->status)) }}</strong></article>
        <article class="metric"><span>{{ __('Renewal date') }}</span><strong>{{ substr($university->renews_at, 0, 10) }}</strong></article>
    </div>
    <section class="panel">
        <h2>{{ __('University payments') }}</h2>
        <p>{{ __('Contact the platform owner to renew or change your plan.') }}</p>
        @include('partials.payments', ['payments'=>$rows])
    </section>
@endif
@endsection
