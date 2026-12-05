@php
    $isLogin = request()->routeIs('filament.cotizacion.auth.login', 'filament.administracion.auth.login');
@endphp

@if ($isLogin)
    <span class="orbit-login-brand">
        <span class="orbit-login-brand__identity">
            <x-juse-mark alt="JUSE" class="size-9" />
            <span class="grid leading-tight">
                <span class="text-sm font-extrabold tracking-[0.12em] text-slate-950 dark:text-white">JUSE</span>
                <span class="text-[0.58rem] font-semibold tracking-[0.1em] text-slate-500 dark:text-slate-400">
                    CONSULTORÍA INTEGRAL
                </span>
            </span>
        </span>
        <x-theme-toggle variant="login" />
    </span>
@else
    <x-juse-mark alt="JUSE" class="size-9" />
@endif
