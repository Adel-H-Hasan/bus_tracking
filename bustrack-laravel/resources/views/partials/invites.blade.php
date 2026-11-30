<section class="panel">
    <h2>{{ __('Send an invitation') }}</h2>
    <form method="post" action="{{ route('admin.invite') }}" class="stack">
        @csrf
        <input type="hidden" name="role" value="{{ $role }}">
        <label>{{ __('Email address') }}<input type="email" name="email" required dir="ltr"></label>
        <button>{{ __('Create invitation link') }}</button>
    </form>
    @if($invites->isNotEmpty())
    <h3>{{ __('Recent invitations') }}</h3>
    <ul class="plain-list">
        @foreach($invites as $item)
            <li><bdi>{{ $item->email }}</bdi> <span class="pill">{{ __($item->accepted_at ? 'Accepted' : ($item->expires_at <= now()->toDateTimeString() ? 'Expired' : 'Pending')) }}</span></li>
        @endforeach
    </ul>
    {{ $invites->links('pagination') }}
    @endif
</section>
