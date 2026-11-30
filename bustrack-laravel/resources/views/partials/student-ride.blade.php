<div class="tracking-layout student-ride">
    <section class="panel ride-overview">
        <div class="panel-heading">
            <h2>{{ __('Selected bus') }}</h2>
            <div class="student-ride-actions">
                <button type="button" class="ghost small" data-refresh>{{ __('Refresh') }}</button>
                <button type="button" class="ghost small" data-change-bus aria-haspopup="dialog">{{ __('Change bus') }}</button>
            </div>
        </div>
        <div class="bus-detail" data-bus-detail tabindex="-1" aria-label="{{ __('Selected bus') }}">
            <p class="muted">{{ __('Loading bus details…') }}</p>
        </div>
        @include('partials.student-wait')
    </section>
    @include('partials.live-map')
    <a class="student-feedback-link" href="{{ route('student.feedback.index') }}" data-ride-feedback>{{ __('Send feedback') }}</a>

    <dialog class="student-bus-dialog" data-bus-dialog aria-labelledby="student-bus-dialog-title">
        <div class="panel-heading">
            <h2 id="student-bus-dialog-title">{{ __('Change bus') }}</h2>
            <form method="dialog"><button class="ghost small">{{ __('Close') }}</button></form>
        </div>
        @include('partials.live-bus-picker', ['stopOptions' => $stops])
    </dialog>
</div>
