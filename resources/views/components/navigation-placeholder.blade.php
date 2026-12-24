<div class="junova-loading-screen" data-orbit-loading-screen aria-hidden="true"
    @guest
        data-login-url="{{ route('login') }}" data-register-url="{{ route('registration.create') }}"
    @endguest
>
    <span class="sr-only" role="status" aria-live="polite"></span>
    <div class="junova-placeholder" aria-hidden="true">
        <div class="junova-placeholder__title"><i></i><i></i></div>
        <div class="junova-placeholder__body">
            <div><i></i><i></i></div>
            <div><i></i><i></i></div>
            <div><i></i><i></i></div>
            <div><i></i><i></i></div>
        </div>
    </div>
</div>
