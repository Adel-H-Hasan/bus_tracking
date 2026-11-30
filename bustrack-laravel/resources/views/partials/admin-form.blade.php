<form method="post" action="{{ route('admin.save', $section) }}" class="stack">
    @csrf
    @if(isset($record))<input type="hidden" name="record_id" value="{{ $record->id }}">@endif
    @if($section === 'buses')
        <label>{{ __('Bus name') }} <input name="name" required value="{{ old('name', $record->name ?? '') }}"></label>
        <label>{{ __('Capacity') }} <input type="number" name="capacity" min="1" max="200" required value="{{ old('capacity', $record->capacity ?? '') }}"></label>
        @include('partials.picker', ['kind'=>'routes','name'=>'bus_route_id','label'=>'Route','value'=>$record->bus_route_id ?? null])
        @include('partials.picker', ['kind'=>'drivers','name'=>'driver_id','label'=>'Driver','required'=>false,'value'=>$record->driver_id ?? null])
    @elseif($section === 'routes')
        <label>{{ __('Route name') }} <input name="name" required value="{{ old('name', $record->name ?? '') }}"></label>
        <div class="route-builder" data-route-builder data-labels="{{ json_encode(['name'=>__('Stop name'),'lat'=>__('Latitude'),'lng'=>__('Longitude'),'remove'=>__('Remove stop')]) }}" data-stops="{{ json_encode(old('stops', isset($record) ? json_decode($record->stops, true) : [])) }}">
            <div class="map edit-map" data-map aria-label="{{ __('Route editor map') }}"></div>
            <p class="muted">{{ __('Click the map or enter coordinates to add stops in route order.') }}</p>
            @include('partials.weather', ['preview' => true])
            <div data-stops-list></div>
            <button type="button" class="ghost" data-add-stop>{{ __('Add stop') }}</button>
        </div>
    @elseif($section === 'schedules')
        <label>{{ __('Trip label') }}<input name="label" required value="{{ old('label', $record->label ?? '') }}"></label>
        @include('partials.picker', ['kind'=>'buses','name'=>'bus_id','label'=>'Bus','value'=>$record->bus_id ?? null])
        <label>{{ __('Departure time') }}<input type="datetime-local" name="starts_at" required value="{{ old('starts_at', isset($record) ? str_replace(' ', 'T', substr($record->starts_at, 0, 16)) : '') }}"></label>
    @elseif($section === 'semesters')
        <label>{{ __('Semester name') }}<input name="name" required value="{{ old('name', $record->name ?? '') }}"></label>
        <div class="fields">
            <label>{{ __('Starts on') }}<input type="date" name="starts_on" required value="{{ old('starts_on', isset($record) ? substr($record->starts_on, 0, 10) : '') }}"></label>
            <label>{{ __('Ends on') }}<input type="date" name="ends_on" required value="{{ old('ends_on', isset($record) ? substr($record->ends_on, 0, 10) : '') }}"></label>
        </div>
        <label>{{ __('Student price') }} (JOD)<input name="price" inputmode="decimal" required value="{{ old('price', isset($record) ? $record->price_fils / 1000 : '') }}"></label>
        @if(config('bustrack.payment_driver') === 'stripe')
            <label>{{ __('Stripe charge in US cents') }}<input type="number" min="50" max="100000" name="stripe_price_cents" required value="{{ old('stripe_price_cents', $record->stripe_price_cents ?? '') }}"></label>
        @endif
        <small class="muted" dir="ltr">{{ config('bustrack.price_min_fils') / 1000 }}–{{ config('bustrack.price_max_fils') / 1000 }} JOD</small>
    @endif
    <button>{{ __($submit ?? 'Save changes') }}</button>
</form>
