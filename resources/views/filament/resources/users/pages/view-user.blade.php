@php
    $avatar = $administrator->getFilamentAvatarUrl();
    $initials = mb_strtoupper(mb_substr($administrator->first_names ?? '', 0, 1).mb_substr($administrator->paternal_surname ?? '', 0, 1));
    [$status, $color] = match (true) {
        (bool) $administrator->suspended_at => ['Acceso suspendido', 'danger'],
        (bool) $administrator->is_approved => ['Acceso activo', 'success'],
        default => ['Pendiente de activación', 'warning'],
    };
@endphp

<x-filament-panels::page>
    <div class="administrator-profile">
        <section class="administrator-profile__hero">
            <div class="administrator-profile__band">
                <img class="administrator-profile__brand-light" src="{{ asset('images/junova-mark-light.svg') }}" alt="">
                <img class="administrator-profile__brand-dark" src="{{ asset('images/junova-mark-dark.svg') }}" alt="">
                <span>JUNOVA</span>
                <x-filament::badge :color="$color">{{ $status }}</x-filament::badge>
            </div>

            <div class="administrator-profile__identity">
                <span class="administrator-profile__portrait" aria-hidden="true">
                    @if ($avatar)
                        <img src="{{ $avatar }}" alt="" width="76" height="84">
                    @else
                        {{ $initials ?: mb_strtoupper(mb_substr($administrator->username, 0, 2)) }}
                    @endif
                </span>
                <div>
                    <h2>{{ $administrator->name ?: $administrator->username }}</h2>
                    <p>{{ '@'.$administrator->username }}</p>
                </div>
            </div>

            <div class="administrator-profile__email">
                <x-heroicon-o-envelope aria-hidden="true" />
                <span>{{ $administrator->email }}</span>
            </div>
        </section>

        <section class="administrator-profile__section">
            <h2>Datos de la cuenta</h2>
            <dl class="administrator-profile__details">
                <div>
                    <dt>Nombre completo</dt>
                    <dd>{{ $administrator->name ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Usuario</dt>
                    <dd>{{ $administrator->username }}</dd>
                </div>
                <div>
                    <dt>Correo</dt>
                    <dd>{{ $administrator->email }}</dd>
                </div>
                <div>
                    <dt>Registrado el</dt>
                    <dd>{{ $administrator->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Último acceso</dt>
                    <dd>{{ $administrator->last_login_at?->format('d/m/Y H:i') ?? 'Sin registro' }}</dd>
                </div>
            </dl>
        </section>

        <section class="administrator-profile__section">
            <h2>Roles y acceso</h2>
            @if ($administrator->roles->isEmpty())
                <p class="administrator-profile__empty">No hay roles asignados a esta cuenta.</p>
            @else
                <div class="administrator-profile__roles">
                    @foreach ($administrator->roles as $role)
                        <article class="administrator-profile__role">
                            <h3>{{ $role->display_name }}</h3>
                            <p>
                                Paneles · {{ \App\Services\PanelCatalog::labels($role->panel_ids) ?: 'Sin panel asignado' }}
                            </p>
                            <details>
                                <summary>Permisos del rol ({{ $role->permissions->count() }})</summary>
                                @if ($role->permissions->isEmpty())
                                    <p class="administrator-profile__empty">Este rol no tiene permisos específicos.</p>
                                @else
                                    <ul>
                                        @foreach ($role->permissions as $permission)
                                            <li>{{ \App\Services\PermissionCatalog::label($permission->name) }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
