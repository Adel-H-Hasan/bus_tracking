@php
    $viewer = auth()->user();
    $symbols = ['overview'=>'▦', 'live'=>'⌖', 'buses'=>'▣', 'routes'=>'↝', 'drivers'=>'♙',
        'schedules'=>'▤', 'students'=>'♙', 'semesters'=>'◫', 'passes'=>'◇', 'feedback'=>'▱',
        'billing'=>'◈', 'settings'=>'⚙'];
    $links = match ($viewer->role) {
        'admin' => collect(\App\Http\Controllers\AdminController::SECTIONS)->map(fn($label, $key) => [
            __($label), route('admin.page', $key), ($section ?? '') === $key, $symbols[$key], $key === 'feedback' ? ($unread ?? 0) : 0,
        ])->all(),
        'student' => [
            [__('My ride'), route('student.home'), request()->routeIs('student.home'), '⌖', 0],
            [__('My passes'), route('student.passes'), request()->routeIs('student.passes', 'checkout.*'), '◇', 0],
            [__('Upcoming departures'), route('student.schedule'), request()->routeIs('student.schedule'), '▤', 0],
            [__('History'), route('student.history'), request()->routeIs('student.history'), '◷', 0],
            [__('Send feedback'), route('student.feedback.index'), request()->routeIs('student.feedback.index'), '▱', 0],
        ],
        'driver' => [
            [__('My trip'), route('driver.home'), request()->routeIs('driver.home'), '▦', 0],
            [__('Upcoming departures'), route('driver.home').'#driver-schedule', false, '▤', 0],
            [__('Waiting students'), route('driver.home').'#driver-pickups', false, '⌖', 0],
            [__('Current vehicle'), route('driver.home').'#driver-vehicle', false, '▣', 0],
        ],
        default => [[__('Universities'), route('platform'), request()->routeIs('platform'), '▦', 0]],
    };
    $groups = $viewer->role === 'admin' ? [
        ['Transport', '▣', ['buses', 'routes', 'drivers', 'schedules']],
        ['Students and passes', '◇', ['students', 'semesters', 'passes']],
        ['University administration', '⚙', ['feedback', 'billing', 'settings']],
    ] : [];
    $primaryLinks = $groups ? array_intersect_key($links, array_flip(['overview', 'live'])) : $links;
    $profile = [__('Profile'), route('profile'), request()->routeIs('profile'), '♙', 0];
@endphp
<aside class="sidebar" id="workspace-nav">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-icon" aria-hidden="true">▰</span>BusTrack</a>
    <nav aria-label="{{ __('Workspace') }}">
        @foreach($primaryLinks as $link)
            @include('partials.workspace-nav-link', ['link' => $link])
        @endforeach
        @foreach($groups as [$label, $symbol, $keys])
            @php
                $activeGroup = in_array($section ?? '', $keys, true);
                $groupCount = array_sum(array_map(fn($key) => $links[$key][4], $keys));
            @endphp
            <details class="workspace-nav-group" name="workspace-nav-groups" @if($activeGroup) open @endif>
                <summary @class(['workspace-nav-summary', 'contains-current' => $activeGroup])>
                    <span class="nav-symbol" aria-hidden="true">{{ $symbol }}</span><span>{{ __($label) }}</span>
                    @if($groupCount)<small class="badge">{{ $groupCount }}</small>@endif
                </summary>
                <div class="workspace-nav-children">
                    @foreach($keys as $key)
                        @include('partials.workspace-nav-link', ['link' => $links[$key]])
                    @endforeach
                </div>
            </details>
        @endforeach
    </nav>
    <div class="workspace-utilities">
        <a class="workspace-profile-link" href="{{ $profile[1] }}" @if($profile[2]) aria-current="page" @endif>
            <span class="nav-symbol" aria-hidden="true">{{ $profile[3] }}</span>{{ $profile[0] }}
        </a>
        <form class="logout" method="post" action="{{ route('logout') }}">@csrf
            <button type="submit"><span class="nav-symbol" aria-hidden="true">↪</span>{{ __('Sign out') }}</button>
        </form>
    </div>
</aside>
<header class="topbar workspace-toolbar">
    <button type="button" class="ghost mobile-nav" data-menu aria-controls="workspace-nav" aria-expanded="false">{{ __('Menu') }}</button>
    <div class="workspace-search" data-workspace-search>
        <span aria-hidden="true" class="search-symbol"></span>
        <input type="search" placeholder="{{ __('Find a page') }}" aria-label="{{ __('Find a page') }}" autocomplete="off" aria-controls="workspace-search-results">
        <div class="workspace-search-results" id="workspace-search-results" hidden>
            @foreach([...array_values($links), $profile] as [$label, $href, $current, $symbol])
                <a href="{{ $href }}"><span class="nav-symbol" aria-hidden="true">{{ $symbol }}</span>{{ $label }}</a>
            @endforeach
            <p class="muted" data-search-empty hidden>{{ __('No matching pages.') }}</p>
        </div>
    </div>
    <div class="toolbar-account">
        @include('partials.language')
        <a class="avatar-chip" href="{{ route('profile') }}" aria-label="{{ __('Profile') }}">
            <span class="avatar-initial" aria-hidden="true">{{ mb_substr(trim($viewer->name), 0, 1) }}</span>
            <span class="avatar-name"><strong>{{ $viewer->name }}</strong><small>{{ __(match($viewer->role) { 'student' => 'Student', 'driver' => 'Driver', 'admin' => 'University admin', default => 'Platform owner' }) }}</small></span>
        </a>
    </div>
</header>
