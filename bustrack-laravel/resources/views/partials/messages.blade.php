@if(session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
@if($errors->any())
    <ul class="notice error" role="alert">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
@endif
@if(session('invitation'))
    <div class="notice"><label>{{ __('Copy the invitation link') }}
        <input readonly value="{{ session('invitation') }}" dir="ltr" data-copy-field>
    </label><button type="button" class="ghost" data-copy>{{ __('Copy') }}</button></div>
@endif
