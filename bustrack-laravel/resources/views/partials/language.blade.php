<form method="post" action="{{ route('locale', app()->isLocale('ar') ? 'en' : 'ar') }}">
    @csrf
    <button type="submit" class="ghost" lang="{{ app()->isLocale('ar') ? 'en' : 'ar' }}">{{ app()->isLocale('ar') ? 'English' : 'العربية' }}</button>
</form>
