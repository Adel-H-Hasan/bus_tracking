<form class="list-search" method="get" @if(!empty($live)) data-bus-search @endif role="search">
    @if(isset($stopOptions))
        <label class="bus-stop-filter">
            {{ __('Area or stop') }}
            <select name="stop" data-stop-filter>
                <option value="">{{ __('All areas and stops') }}</option>
                @foreach($stopOptions as $stopOption)
                    <option value="{{ $stopOption }}">{{ $stopOption }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <input type="search" name="q" maxlength="100" aria-label="{{ __($placeholder) }}" placeholder="{{ __($placeholder) }}" @empty($live) value="{{ request('q') }}" @endempty>
    <button class="ghost small">{{ __('Search') }}</button>
</form>
