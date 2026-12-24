@php
    $administrator = $getRecord();
    $avatar = $administrator->getFilamentAvatarUrl();
    $initials = mb_strtoupper(mb_substr($administrator->first_names ?? '', 0, 1).mb_substr($administrator->paternal_surname ?? '', 0, 1));
    [$status, $color] = match (true) {
        (bool) $administrator->suspended_at => ['Suspendido', 'danger'],
        (bool) $administrator->is_approved => ['Activo', 'success'],
        default => ['Pendiente', 'warning'],
    };
    $roles = $administrator->roles;
@endphp

<div class="administrator-credential">
    <div class="administrator-credential__band">
        <img class="administrator-credential__light" src="{{ asset('images/junova-mark-light.svg') }}" alt="">
        <img class="administrator-credential__dark" src="{{ asset('images/junova-mark-dark.svg') }}" alt="">
        <span>JUNOVA</span>
        <x-filament::badge :color="$color">{{ $status }}</x-filament::badge>
    </div>

    <div class="administrator-credential__identity">
        <span class="administrator-credential__portrait" aria-hidden="true">
            @if ($avatar)
                <img src="{{ $avatar }}" alt="" loading="lazy" width="60" height="68">
            @else
                {{ $initials ?: mb_strtoupper(mb_substr($administrator->username, 0, 2)) }}
            @endif
        </span>
        <div>
            <strong>{{ $administrator->name ?: $administrator->username }}</strong>
            <span>{{ '@'.$administrator->username }}</span>
        </div>
    </div>

    <div class="administrator-credential__email">
        <x-heroicon-o-envelope aria-hidden="true" />
        <span>{{ $administrator->email }}</span>
    </div>

    <dl>
        <dt>{{ $roles->count() === 1 ? 'Rol' : 'Roles' }}</dt>
        <dd class="administrator-credential__roles">
            @forelse ($roles as $role)
                <x-filament::badge color="gray">{{ $role->display_name }}</x-filament::badge>
            @empty
                Sin rol asignado
            @endforelse
        </dd>
    </dl>
</div>
