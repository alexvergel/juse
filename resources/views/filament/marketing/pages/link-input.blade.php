@php
    $original = $getLivewire()->originalLinks[$attribute] ?? '';
    $allowClear = blank($original) || $getLivewire()->canRemoveLinks;
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="mk-editor" x-data="{
        original: @js($original),
        path: @js($getStatePath()),
        message: '',
        get value() { return ($wire.$get(this.path) || '').trim() },
        get url() {
            if (!this.value || /[\s\\]/.test(this.value)) return ''
            try {
                const address = /^https?:\/\//i.test(this.value) ? this.value : 'https://' + this.value
                const parsed = new URL(address)
                return parsed.hostname.includes('.') && !parsed.username && !parsed.password && address.length <= 500 ? address : ''
            } catch { return '' }
        },
        async copyLink() {
            try {
                await navigator.clipboard.writeText(this.url)
                this.message = 'Enlace copiado'
            } catch {
                this.$refs.input.focus()
                this.$refs.input.select()
                this.message = 'Copia la dirección seleccionada'
            }
        }
    }">
        <div class="mk-url">
            <input id="{{ $getId() }}" x-ref="input" wire:model="{{ $getStatePath() }}" type="text"
                inputmode="url" autocomplete="off" spellcheck="false" maxlength="500" placeholder="https://..."
                x-on:input="message = ''" @if ($errors->has($getStatePath())) aria-invalid="true" @endif>
            <a x-bind:href="url || null" x-bind:aria-disabled="!url" target="_blank" rel="noopener noreferrer"
               aria-label="Abrir {{ $getLabel() }}" title="Abrir enlace">
                <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" />
            </a>
            <button type="button" x-bind:disabled="!url" x-on:click="copyLink()" title="Copiar enlace" aria-label="Copiar {{ $getLabel() }}">
                <x-filament::icon icon="heroicon-o-square-2-stack" />
            </button>
            @if ($allowClear)
                <button type="button" x-bind:disabled="!value" x-on:click="$wire.$set(path, '', false); message = ''"
                    title="Quitar enlace" aria-label="Quitar {{ $getLabel() }}" class="mk-remove">
                    <x-filament::icon icon="heroicon-o-trash" />
                </button>
            @endif
        </div>
        <div class="mk-field-hint" x-cloak x-show="original && !value">
            {{ $allowClear ? 'Se eliminará al guardar.' : 'Tu rol no permite quitar este enlace.' }}
            <button type="button" x-on:click="$wire.$set(path, original, false); message = ''">Deshacer</button>
        </div>
        <span class="mk-field-hint" role="status" x-cloak x-show="message" x-text="message"></span>
    </div>
</x-dynamic-component>
