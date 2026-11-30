<section class="panel ride-actions" id="driver-trip-controls">
    <h2>{{ __('Trip controls') }}</h2>
    <p class="notice" data-live-message role="status" hidden></p>
    <div data-trip-idle hidden>
        <form method="post" action="{{ route('driver.start') }}" class="stack">@csrf
            <label>{{ __('Scheduled departure') }}
                <select name="schedule_id">
                    <option value="">{{ __('Unscheduled trip') }}</option>
                    @foreach($schedules as $schedule)
                        <option value="{{ $schedule->id }}">{{ $schedule->label }} · {{ substr($schedule->starts_at, 0, 16) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="check rider-consent"><input type="checkbox" name="demo" value="1">{{ __('Demo trip (simulated GPS)') }}</label>
            <button>{{ __('Start trip') }}</button>
        </form>
    </div>
    <div data-trip-active class="stack" hidden>
        <div class="driver-board">
            <button data-camera type="button">{{ __('Scan boarding QR') }}</button>
            <video data-camera-preview playsinline muted hidden></video>
            <form class="inline" data-board-form>
                <input name="code" aria-label="{{ __('Boarding code') }}" placeholder="{{ __('Boarding code') }}" required dir="ltr">
                <button class="ghost">{{ __('Board') }}</button>
            </form>
            <button data-manual-board type="button" class="ghost">{{ __('Count anonymous passenger') }}</button>
        </div>
        <div class="driver-service-actions">
            <button data-gps type="button" class="ghost">{{ __('Turn on GPS') }}</button>
            <button data-enable-sound type="button" class="ghost">{{ __('Enable pickup sound') }}</button>
            <form method="post" action="{{ route('driver.end') }}">@csrf
                <button class="ghost end-trip">{{ __('End trip') }}</button>
            </form>
        </div>
    </div>
</section>
