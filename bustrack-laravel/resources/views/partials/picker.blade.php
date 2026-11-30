<div class="picker" data-picker="{{ route('admin.options', $kind) }}" data-value="{{ old($name, $value ?? '') }}">
    <label>{{ __($label) }}
        <select name="{{ $name }}" @required($required ?? true)>
            <option value="">{{ __('Select') }}</option>
            @if(old($name, $value ?? ''))<option value="{{ old($name, $value ?? '') }}" selected>#{{ old($name, $value ?? '') }}</option>@endif
        </select>
    </label>
    <div class="picker-controls">
        <input type="search" aria-label="{{ __('Search options') }}" placeholder="{{ __('Search options') }}">
        <button type="button" class="ghost small" data-previous aria-label="{{ __('Previous') }}">‹</button>
        <span data-page>1</span>
        <button type="button" class="ghost small" data-next aria-label="{{ __('Next') }}">›</button>
    </div>
</div>
