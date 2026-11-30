@extends('layout')
@section('title', __('Edit record'))
@section('content')
<section class="panel narrow">
    @include('partials.admin-form')
    <p><a href="{{ route('admin.page', $section) }}">{{ __('Back') }}</a></p>
</section>
@endsection
