<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-cyan-800 dark:text-cyan-300">Empleado</p>
                    <h2 class="mt-1 break-words text-2xl font-semibold text-slate-950 dark:text-white">{{ $employee->name }}</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $employee->email }}</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-sm font-semibold {{ $employee->is_approved && ! $employee->suspended_at ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-300/10 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 dark:bg-amber-300/10 dark:text-amber-200' }}">
                    {{ $employee->suspended_at ? 'Acceso suspendido' : ($employee->is_approved ? 'Acceso activo' : 'Pendiente de activación') }}
                </span>
            </div>

            <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-950">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Usuario</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-900 dark:text-white">{{ $employee->username }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-950">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Correo</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-900 dark:text-white">{{ $employee->email }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-950">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Registrado el</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900 dark:text-white">{{ $employee->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900 sm:p-6">
            <h2 class="text-base font-semibold text-slate-950 dark:text-white">Roles y áreas</h2>
            @if ($employee->roles->isEmpty())
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">El empleado no tiene roles asignados.</p>
            @else
                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($employee->roles as $role)
                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-950">
                            <h3 class="font-semibold text-slate-950 dark:text-white">{{ $role->display_name }}</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ $role->area?->nombre ?? 'Sin área asignada' }}
                            </p>
                            <p>{{ \App\Services\PanelCatalog::labels($role->panel_ids) ?: 'Sin panel asignado' }}</p>
                            <details class="ja-details">
                                <summary>Permisos del rol ({{ $role->permissions->count() }})</summary>
                                @foreach ($role->permissions as $permission)
                                    <p>{{ \App\Services\PermissionCatalog::label($permission->name) }}</p>
                                @endforeach
                            </details>
                            @if ($role->area?->companies->isNotEmpty())
                                <ul class="mt-3 space-y-1 text-sm text-slate-700 dark:text-slate-200">
                                    @foreach ($role->area->companies as $company)
                                        <li>{{ $company->legal_name }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
        <section class="ja-box">
            <h2>Historial de acceso</h2>
            <p>Último inicio de sesión · {{ $employee->last_login_at?->format('d/m/Y H:i') ?? 'Sin registro' }}</p>
            @foreach (\Spatie\Activitylog\Models\Activity::forSubject($employee)->where('log_name', 'accesos')->with('causer')->latest('id')->take(20)->get() as $change)
                <div class="ja-line"><span>{{ $change->description }}</span><small>{{ $change->causer?->name }} · {{ $change->created_at->format('d/m/Y H:i') }}</small></div>
            @endforeach
        </section>
    </div>
</x-filament-panels::page>
