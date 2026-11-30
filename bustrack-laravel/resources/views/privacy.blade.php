@extends('layout')
@section('title', __('Location privacy'))
@section('content')
<section class="panel narrow">
    <h2>{{ __('Location privacy') }}</h2>
    <p>{{ __('Your pickup location is shared only with the assigned driver while you wait. It is removed when you cancel, board, or the trip ends. Waiting requests expire after 20 minutes.') }}</p>
    <p>{{ __('Driver location is shared with authorized members of the university during a trip. The university can retain trip movement records for up to 30 days.') }}</p>
</section>
@endsection
