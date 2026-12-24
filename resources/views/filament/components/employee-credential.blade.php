@php
    $employee = $getRecord();
    $avatar = $employee->getFilamentAvatarUrl();
    $initials = mb_strtoupper(mb_substr($employee->first_names ?? '', 0, 1).mb_substr($employee->paternal_surname ?? '', 0, 1));
    [$status, $color] = match (true) {
        (bool) $employee->suspended_at => ['Suspendido', 'danger'],
        (bool) $employee->is_approved => ['Activo', 'success'],
        default => ['Pendiente', 'warning'],
    };
    $roles = $employee->roles;
    $areas = $roles->pluck('area.nombre')->filter()->unique();
@endphp

<div class="employee-credential">
    <div class="employee-credential__band">
        <img class="employee-credential__light" src="{{ asset('images/junova-mark-light.svg') }}" alt="">
        <img class="employee-credential__dark" src="{{ asset('images/junova-mark-dark.svg') }}" alt="">
        <span>JUNOVA</span>
        <x-filament::badge :color="$color">{{ $status }}</x-filament::badge>
    </div>

    <div class="employee-credential__identity">
        <span class="employee-credential__portrait" aria-hidden="true">
            @if ($avatar)
                <img src="{{ $avatar }}" alt="" loading="lazy" width="60" height="68">
            @else
                {{ $initials ?: mb_strtoupper(mb_substr($employee->username, 0, 2)) }}
            @endif
        </span>
        <div>
            <strong>{{ $employee->name ?: $employee->username }}</strong>
            <span>{{ '@'.$employee->username }}</span>
        </div>
    </div>

    <div class="employee-credential__email">
        <x-heroicon-o-envelope aria-hidden="true" />
        <span>{{ $employee->email }}</span>
    </div>

    <dl>
        <dt>Área</dt>
        <dd>{{ $areas->implode(' · ') ?: 'Sin área asignada' }}</dd>
        <dt>{{ $roles->count() > 1 ? 'Roles' : 'Rol' }}</dt>
        <dd>{{ $roles->pluck('display_name')->implode(' · ') ?: 'Sin rol asignado' }}</dd>
    </dl>
</div>
