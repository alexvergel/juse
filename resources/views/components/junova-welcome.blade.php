<x-junova-header :user="null">
    <x-slot:welcomeDate>
        <time class="junova-welcome-date" datetime="{{ $now->toDateString() }}">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                <rect x="3" y="5" width="18" height="16" rx="3"/>
                <path d="M7 3v4m10-4v4M3 10h18m-14 4h2m3 0h2m-7 3h2"/>
            </svg>
            <span>Hoy es {{ $now->locale('es')->translatedFormat('l j \d\e F') }}.</span>
            <span class="junova-welcome-date__short" aria-hidden="true">{{ $now->translatedFormat('j M') }}</span>
        </time>
    </x-slot:welcomeDate>
</x-junova-header>

<main id="contenido" class="junova-welcome">
    <div class="junova-welcome__copy">
        <h1>{{ $greeting['title'] }}</h1>
        <p class="junova-welcome__greeting">{{ $greeting['message'] }}</p>
        <p class="junova-welcome__intro">JUNOVA es el espacio digital de trabajo del equipo. Inicia sesión para continuar.</p>
        <nav class="junova-welcome__actions" aria-label="Acceso a JUNOVA">
            <a href="{{ route('login') }}" aria-label="Iniciar sesión en JUNOVA" class="junova-welcome__login">
                Iniciar sesión
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 12h16m-6-6 6 6-6 6"/>
                </svg>
            </a>
            <a href="{{ route('registration.create') }}" aria-label="Solicitar acceso a JUNOVA">Solicitar acceso</a>
        </nav>
    </div>
    <x-juse-mark alt="" class="junova-welcome__watermark" draggable="false" />
</main>

<footer class="junova-footer junova-welcome-footer">
    <span>© {{ $now->year }} JUSE Consultoría Integral</span>
    <span>
        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <path d="M7 10V7a5 5 0 0 1 10 0v3m-5 5v2"/>
            <rect x="4" y="10" width="16" height="11" rx="3"/>
        </svg>
        El acceso a la información interna está reservado al personal autorizado.
    </span>
</footer>
