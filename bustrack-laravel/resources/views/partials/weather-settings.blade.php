<section class="panel narrow">
    <h2>{{ __('Campus weather location') }}</h2>
    <p>{{ __('Choose a point on the map or enter coordinates. Saving shares this forecast with your university.') }}</p>
    <form method="post" action="{{ route('weather.location') }}" class="stack" data-weather-editor>
        @csrf
        <label>{{ __('Location name') }} <input name="name" required maxlength="100" value="{{ old('name', $university->weather_location ?? $university->name) }}"></label>
        <div class="map edit-map" data-weather-map aria-label="{{ __('Campus weather location') }}"></div>
        <div class="fields">
            <label>{{ __('Latitude') }}<input type="number" min="-90" max="90" name="lat" required step="any" value="{{ old('lat', $university->weather_lat ?? '') }}"></label>
            <label>{{ __('Longitude') }}<input type="number" min="-180" max="180" name="lng" required step="any" value="{{ old('lng', $university->weather_lng ?? '') }}"></label>
        </div>
        @include('partials.weather', ['preview' => true])
        <button>{{ __('Save weather location') }}</button>
    </form>
</section>
