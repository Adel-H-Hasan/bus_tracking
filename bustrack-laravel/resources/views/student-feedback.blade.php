@extends('layout')
@section('title', __('Send feedback'))
@section('content')
<section class="panel">
    @if($canSend)
        <form class="stack" method="post" action="{{ route('student.feedback') }}">@csrf
            @if($bus)
                <input name="bus_id" type="hidden" value="{{ $bus->id }}">
                <p class="muted">{{ __('Bus') }} · <bdi>{{ $bus->name }}</bdi> <a href="{{ route('student.feedback.index') }}">{{ __('Remove bus') }}</a></p>
            @endif
            <label>{{ __('Your comment') }}<textarea name="body" required maxlength="1500" rows="4">{{ old('body') }}</textarea></label>
            <button>{{ __('Send feedback') }}</button>
        </form>
    @else
        <p class="muted">{{ __('An active semester pass is required to send feedback.') }}</p>
        <a class="button ghost" href="{{ route('student.passes') }}">{{ __('My passes') }}</a>
    @endif
</section>
<section class="panel">
    <h2>{{ __('My feedback') }}</h2>
    <div class="list rider-feedback">
        @forelse($feedback as $comment)
            <article>
                <p>{{ $comment->body }}</p>
                <small class="muted">@if($comment->bus_name){{ $comment->bus_name }} · @endif<bdi>{{ substr($comment->created_at, 0, 16) }}</bdi> · {{ __($comment->reviewed_at ? 'Reviewed' : 'Pending') }}</small>
            </article>
        @empty
            <p class="muted">{{ __('No feedback yet.') }}</p>
        @endforelse
    </div>
    {{ $feedback->links('pagination') }}
</section>
@endsection
