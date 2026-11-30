<div class="student-pickup">
    <div class="student-ride-actions">
        <button type="button" data-pickup-toggle aria-expanded="false" aria-controls="student-pickup" disabled>{{ __('Request a pickup') }}</button>
        <span class="list-status" data-state="live" data-wait-status role="status" hidden>{{ __('Driver notified.') }}</span>
        <button type="button" class="ghost" data-cancel-wait hidden>{{ __('Cancel waiting') }}</button>
    </div>
    <p class="muted" data-wait-unavailable hidden></p>
    <p class="notice" data-live-message role="status" hidden></p>
    <div class="student-wait stack" id="student-pickup" data-pickup-form hidden>
        <div class="pickup-fields">
            <label>{{ __('Choose a pickup stop') }} <select data-pickup-stop><option value="">{{ __('Select') }}</option></select></label>
            <button type="button" class="ghost" data-get-location>{{ __('Use my location') }}</button>
        </div>
        <p><a href="#ride-map">{{ __('Tap the map to set a pickup point') }}</a></p>
        <p class="muted" data-pickup-selected role="status" hidden>{{ __('Pickup point selected.') }}</p>
        <label class="check rider-consent"><input type="checkbox" data-consent> {{ __('Share my pickup location with this driver while I wait.') }}</label>
        <div class="student-ride-actions">
            <button type="button" data-wait>{{ __('Send pickup request') }}</button>
            <button type="button" class="ghost" data-close-pickup>{{ __('Close') }}</button>
        </div>
        <a href="{{ route('privacy') }}" class="rider-text-link">{{ __('Location privacy') }}</a>
    </div>
</div>
