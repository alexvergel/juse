<div
    x-data="{
        visible: false, screen: 'records', pending: null, recovery: null,
        reset() {
            clearTimeout(this.pending);
            clearTimeout(this.recovery);
            this.visible = false;
        },
        destroy() { this.reset() }
    }"
    x-cloak
    x-show="visible"
    x-bind:aria-hidden="(! visible).toString()"
    x-bind:aria-busy="visible.toString()"
    x-on:livewire:navigated.window="reset()"
    x-on:livewire:navigating.window="clearTimeout(pending)"
    x-on:pageshow.window="reset()"
    x-on:keydown.escape.window="reset()"
    x-on:livewire:navigate.window="
        reset();
        if ($event.detail.cached || $event.defaultPrevented) return;
        const destination = new URL($event.detail.url);
        const pathSegments = destination.pathname.split('/').filter(Boolean);
        const productsIndex = pathSegments.indexOf('productos');
        const productSegments = productsIndex === -1 ? [] : pathSegments.slice(productsIndex + 1);

        if (pathSegments[0] === $el.dataset.panelPrefix && productsIndex !== -1) {
            screen = productSegments[0] === 'asignar'
                ? 'assignment'
                : productSegments[0] === 'empresas'
                    ? 'catalog'
                    : productSegments.length === 0
                        ? 'companies'
                        : productSegments.some((segment) => ['crear', 'editar', 'create', 'edit'].includes(segment))
                            ? 'form'
                            : 'records';
        } else {
            const collectionIndex = pathSegments.findIndex((segment) => ['cotizaciones', 'valorizaciones'].includes(segment));
            const collectionTail = collectionIndex === -1 ? [] : pathSegments.slice(collectionIndex + 1);
            screen = pathSegments.some((segment) => ['crear', 'editar', 'create', 'edit'].includes(segment))
                ? 'form'
                : pathSegments.some((segment) => ['reportes', 'reports'].includes(segment))
                    ? 'reports'
                    : collectionTail.length === 1
                        ? 'detail'
                        : 'records';
        }

        pending = setTimeout(() => {
            if ($event.defaultPrevented) return;
            visible = true;
            recovery = setTimeout(() => reset(), 12000);
        }, 180);
    "
    data-filament-navigation-skeleton
    data-panel-prefix="{{ request()->segment(1) }}"
    class="z-[9999] overflow-y-auto bg-[#f5f7f9] text-slate-950 dark:bg-[#0a1420] dark:text-slate-50"
>
    <span class="sr-only" role="status" aria-live="polite">Cargando vista.</span>

    <div class="flex min-h-full w-full">
        <div class="flex min-w-0 flex-1 flex-col">
            <div aria-hidden="true" class="w-full flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div class="h-7 w-40 max-w-[45%] animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                    <div class="h-10 w-28 shrink-0 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800 sm:w-36"></div>
                </div>

                <div x-show="screen === 'records'" class="space-y-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="h-10 w-full animate-pulse rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-slate-900 sm:max-w-sm"></div>
                        <div class="grid grid-cols-2 gap-2 sm:flex">
                            <div class="h-10 animate-pulse rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-slate-900 sm:w-28"></div>
                            <div class="h-10 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800 sm:w-28"></div>
                        </div>
                    </div>

                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/10 dark:bg-[#101f2d]">
                        <div class="hidden grid-cols-[minmax(0,1.1fr)_minmax(0,1.5fr)_minmax(5rem,0.6fr)_minmax(4rem,0.5fr)] gap-4 border-b border-slate-200 px-4 py-3 dark:border-white/10 lg:grid">
                            <div class="h-3 w-2/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-3 w-1/3 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-3 w-3/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-3 w-2/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach (range(1, 7) as $row)
                                <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 px-4 py-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1.5fr)_minmax(5rem,0.6fr)_minmax(4rem,0.5fr)]">
                                    <div class="min-w-0 space-y-2">
                                        <div @class(['h-3 animate-pulse rounded bg-slate-200 dark:bg-slate-800', 'w-3/5' => $row % 2, 'w-2/5' => ! ($row % 2)])></div>
                                        <div class="h-2.5 w-2/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900 lg:hidden"></div>
                                    </div>
                                    <div class="hidden h-3 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900 lg:block"></div>
                                    <div class="hidden h-3 w-2/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900 lg:block"></div>
                                    <div class="h-3 w-12 animate-pulse justify-self-end rounded bg-slate-200 dark:bg-slate-800"></div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>

                <div x-show="screen === 'companies'" class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                    @foreach (range(1, 3) as $card)
                        <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-[#101f2d]">
                            <div class="flex items-center gap-3">
                                <div class="size-11 shrink-0 animate-pulse rounded-xl bg-cyan-100 dark:bg-cyan-950/60"></div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="h-2.5 w-1/4 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    <div class="h-4 w-3/5 max-w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach (range(1, 2) as $metric)
                                    <div class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-900">
                                        <div class="h-2.5 w-4/5 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <div class="h-5 w-1/3 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="border-t border-slate-100 pt-4 dark:border-white/10">
                                <div class="h-3.5 w-28 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            </div>
                        </section>
                    @endforeach
                </div>

                <div x-show="screen === 'catalog'" class="overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-white/10 dark:bg-[#101f2d]">
                    <div class="min-w-[760px]">
                        <div class="grid grid-cols-[minmax(4rem,0.8fr)_minmax(5rem,0.9fr)_minmax(12rem,2fr)_minmax(5rem,0.8fr)_minmax(4rem,0.7fr)_minmax(4rem,0.6fr)] gap-4 border-b border-slate-200 px-4 py-3 dark:border-white/10">
                            @foreach (range(1, 6) as $column)
                                <div class="h-3 w-3/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            @endforeach
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach (range(1, 7) as $row)
                                <div class="grid grid-cols-[minmax(4rem,0.8fr)_minmax(5rem,0.9fr)_minmax(12rem,2fr)_minmax(5rem,0.8fr)_minmax(4rem,0.7fr)_minmax(4rem,0.6fr)] items-center gap-4 px-4 py-4">
                                    <div class="h-3 w-3/4 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    <div class="space-y-2">
                                        <div class="h-3 w-4/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                        <div class="h-2.5 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    </div>
                                    <div class="space-y-2">
                                        <div @class(['h-3 animate-pulse rounded bg-slate-200 dark:bg-slate-800', 'w-4/5' => $row % 2, 'w-3/5' => ! ($row % 2)])></div>
                                        <div class="h-2.5 w-2/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    </div>
                                    <div class="space-y-2">
                                        <div class="h-3 w-3/4 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                        <div class="h-2.5 w-1/2 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    </div>
                                    <div class="h-6 w-16 animate-pulse rounded-full bg-emerald-100 dark:bg-emerald-950/60"></div>
                                    <div class="h-3 w-10 animate-pulse justify-self-end rounded bg-cyan-100 dark:bg-cyan-950/60"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div x-show="screen === 'assignment'" class="space-y-5">
                    <section class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#101f2d] sm:p-6">
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            @foreach (range(1, 3) as $field)
                                <div class="space-y-2.5">
                                    <div @class(['h-3 animate-pulse rounded bg-slate-200 dark:bg-slate-800', 'w-1/3' => $field % 2, 'w-2/5' => ! ($field % 2)])></div>
                                    <div class="h-10 animate-pulse rounded-lg border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-900"></div>
                                    @if ($field === 3)
                                        <div class="h-2.5 w-4/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="flex flex-col justify-between gap-4 border-t border-slate-200 pt-4 dark:border-white/10 sm:flex-row sm:items-center">
                            <div class="max-w-2xl space-y-2">
                                <div class="h-3 w-4/5 max-w-lg animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                <div class="h-3 w-3/5 max-w-md animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                            </div>
                            <div class="h-10 w-48 animate-pulse rounded-lg bg-cyan-100 dark:bg-cyan-950/60"></div>
                        </div>
                    </section>
                    <div class="space-y-2">
                        <div class="h-3 w-full max-w-3xl animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                        <div class="h-3 w-4/5 max-w-2xl animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                    </div>
                </div>

                <div x-show="screen === 'reports'" class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (range(1, 3) as $card)
                            <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-[#101f2d]">
                                <div class="h-3 w-2/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-7 w-1/3 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="h-3 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid gap-5 xl:grid-cols-2">
                        @foreach (range(1, 2) as $section)
                            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-[#101f2d]">
                                <div class="h-4 w-2/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                <div class="space-y-4">
                                    @foreach (range(1, 4) as $row)
                                        <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-4 dark:border-white/10">
                                            <div class="min-w-0 flex-1 space-y-2">
                                                <div class="h-3 w-2/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                                <div class="h-2.5 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                            </div>
                                            <div class="h-3 w-1/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                </div>

                <div x-show="screen === 'form'" class="max-w-5xl space-y-5">
                    <section class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#101f2d] sm:p-6">
                        <div class="h-4 w-36 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                        <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2">
                            @foreach (range(1, 8) as $field)
                                <div class="min-w-0 space-y-2.5">
                                    <div @class(['h-3 animate-pulse rounded bg-slate-200 dark:bg-slate-800', 'w-1/3' => $field % 2, 'w-2/5' => ! ($field % 2)])></div>
                                    <div class="h-10 animate-pulse rounded-lg border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-900"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5 dark:border-white/10">
                            <div class="h-10 w-24 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-900"></div>
                            <div class="h-10 w-32 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                    </section>
                </div>

                <div x-show="screen === 'detail'" class="space-y-5">
                    <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1.65fr)_minmax(17rem,0.8fr)]">
                        <section class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/10 dark:bg-[#101f2d]">
                            <div class="flex items-center gap-3 border-b border-slate-200 p-4 dark:border-white/10 sm:p-5">
                                <div class="size-10 shrink-0 animate-pulse rounded-xl bg-cyan-100 dark:bg-cyan-950/60"></div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="h-4 w-40 max-w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    <div class="h-3 w-64 max-w-full animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                </div>
                            </div>

                            <div class="space-y-6 p-4 sm:p-6">
                                <div class="flex items-center justify-between gap-4 rounded-xl border border-cyan-100 bg-cyan-50/70 p-4 dark:border-cyan-900/50 dark:bg-cyan-950/20">
                                    <div class="min-w-0 space-y-2">
                                        <div class="h-2.5 w-28 animate-pulse rounded bg-cyan-100 dark:bg-cyan-900/60"></div>
                                        <div class="h-4 w-36 max-w-full animate-pulse rounded bg-slate-300 dark:bg-slate-700"></div>
                                    </div>
                                    <div class="size-6 shrink-0 animate-pulse rounded bg-cyan-100 dark:bg-cyan-900/60"></div>
                                </div>

                                @foreach (range(1, 3) as $section)
                                    <div class="space-y-3">
                                        <div class="h-2.5 w-32 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                        <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                                            @foreach (range(1, 4) as $field)
                                                <div class="min-w-0 space-y-2 border-b border-slate-100 pb-3 dark:border-white/10">
                                                    <div class="h-2.5 w-24 max-w-full animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                                    <div class="h-3.5 w-36 max-w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach

                                <div class="space-y-2 rounded-lg bg-slate-50 p-4 dark:bg-slate-900/70">
                                    <div class="h-2.5 w-24 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    <div class="h-3 w-4/5 max-w-full animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                </div>
                            </div>
                        </section>

                        <aside class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#101f2d] sm:p-5">
                            <div class="h-3.5 w-36 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                            <div class="mx-auto aspect-square w-full max-w-[15rem] animate-pulse rounded-xl bg-slate-100 dark:bg-slate-900"></div>
                            <div class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 dark:border-white/10">
                                <div class="size-9 shrink-0 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="h-3 w-28 max-w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    <div class="h-2.5 w-36 max-w-full animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                </div>
                            </div>
                        </aside>
                    </div>

                    <div class="grid gap-5 md:grid-cols-3">
                        @foreach (range(1, 3) as $section)
                            <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#101f2d] sm:p-5">
                                <div class="space-y-2">
                                    <div class="h-3.5 w-36 max-w-full animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    <div class="h-2.5 w-48 max-w-full animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                </div>
                                @foreach (range(1, 2) as $row)
                                    <div class="flex items-center justify-between gap-4 border-t border-slate-100 pt-3 dark:border-white/10">
                                        <div class="h-3 w-2/5 animate-pulse rounded bg-slate-100 dark:bg-slate-900"></div>
                                        <div class="h-3 w-1/5 animate-pulse rounded bg-slate-200 dark:bg-slate-800"></div>
                                    </div>
                                @endforeach
                            </section>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
