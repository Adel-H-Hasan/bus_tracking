<main class="login-screen">
    <aside class="login-cover">
        <div class="login-photo">
            <img src="{{ asset('campus-station.webp') }}" alt="" width="937" height="1250" fetchpriority="high">
        </div>
        <div class="login-cover-copy">
            <h2>{{ __('Your campus, connected.') }}</h2>
            <p>{{ __('Track the shuttle, see its arrival time, and plan your ride to campus.') }}</p>
        </div>
    </aside>
    <section class="login-form-side" aria-labelledby="login-title">
        <header class="login-toolbar">
            <a class="login-wordmark" href="{{ route('home') }}" aria-label="BusTrack"><span aria-hidden="true">▰</span>BusTrack</a>
            @include('partials.language')
        </header>
        <div class="login-form-card">
            <h1 id="login-title">{{ __('Welcome back') }}</h1>
            <p class="login-intro">{{ __('Sign in to your BusTrack account.') }}</p>
            @include('partials.messages')
            <form method="post" action="{{ route('login.submit') }}" class="login-form">
                @csrf
                <label>{{ __('Email address') }}
                    <input type="email" name="email" required autocomplete="username" dir="ltr"
                        value="{{ old('email') }}" placeholder="name@university.edu">
                </label>
                <div class="login-password">
                    <label for="login-password">{{ __('Password') }}</label>
                    <div class="login-password-input">
                        <input id="login-password" type="password" name="password" required autocomplete="current-password">
                        <button type="button" class="ghost" data-password-toggle aria-controls="login-password" aria-pressed="false"
                            data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}" hidden>{{ __('Show') }}</button>
                    </div>
                </div>
                <div class="login-options">
                    <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> {{ __('Remember me') }}</label>
                    <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
                </div>
                <button class="login-submit">{{ __('Sign in') }}</button>
            </form>
            <nav class="login-secondary" aria-label="{{ __('Account') }}">
                <a href="{{ route('invite.form') }}">{{ __('Accept an invitation') }}</a>
                <a href="{{ route('university.register') }}">{{ __('Register a university') }}</a>
            </nav>
        </div>
        <footer class="login-footer"><a href="{{ route('privacy') }}">{{ __('Location privacy') }}</a></footer>
    </section>
</main>
