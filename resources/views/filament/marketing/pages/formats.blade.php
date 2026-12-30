@php
    $types = \App\Models\CompanyFormat::TYPES;
    $guide = \App\Services\Formats\QuotationTemplate::class;
@endphp
<x-filament-panels::page>
    <div class="fm-workspace">
        @if ($company)
            <section class="fm-bar">
                <label for="fm-company">Empresa</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="fm-company" wire:model.live="companyId" wire:loading.attr="disabled">
                        @foreach ($companies as $option)
                            <option value="{{ $option->id }}">{{ $option->legal_name }}{{ $option->tax_id ? ' · '.$option->tax_id : '' }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <span>{{ $formats->count() }} de 3 formatos</span>
            </section>
            <div class="fm-layout" wire:key="fm-{{ $companyId }}">
                <aside>
                    <div class="fm-box">
                        <h2>Documentos</h2>
                        @foreach ($types as $key => $label)
                            <button type="button" wire:click="$set('type', '{{ $key }}')" wire:loading.attr="disabled"
                                aria-pressed="{{ $key === $type ? 'true' : 'false' }}" class="fm-choice">
                                <x-filament::icon icon="heroicon-o-document-text" class="size-5" />
                                <span>{{ $label }}<small class="{{ $formats->has($key) ? 'fm-ready' : '' }}">{{ $formats->has($key) ? 'Cargado' : 'Sin archivo' }}</small></span>
                                @if ($formats->has($key)) <x-filament::icon icon="heroicon-o-check-circle" class="size-5 fm-ready" /> @endif
                            </button>
                        @endforeach
                    </div>
                    @if ($editable)
                        <form class="fm-box" wire:submit="saveFormat" wire:key="upload-{{ $companyId }}-{{ $type }}-{{ $version }}" x-data="{error:false}">
                            <h2>{{ $active ? 'Reemplazar archivo' : 'Subir archivo' }}</h2>
                            <label class="fm-file" wire:loading.class="opacity-50">
                                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="size-6" />
                                <strong>{{ $file ? $file->getClientOriginalName() : 'Seleccionar Excel' }}</strong>
                                <small>.xlsx · Hasta 5 MB</small>
                                <input type="file" wire:model="file" accept=".xlsx" aria-label="Seleccionar Excel"
                                    x-on:livewire-upload-start="error=false" x-on:livewire-upload-error="error=true" wire:loading.attr="disabled">
                            </label>
                            <small wire:loading wire:target="file">Subiendo archivo…</small>
                            <p x-cloak x-show="error" role="alert" class="fm-error">No se pudo subir el archivo. Revisa el tamaño e inténtalo otra vez.</p>
                            @error('file') <p role="alert" class="fm-error">{{ $message }}</p> @enderror
                            @if ($active && $file)
                                <small>Al guardar se sustituirá el archivo actual de {{ $company->legal_name }}.</small>
                            @endif
                            <x-filament::button wire:key="save-{{ $file ? 1 : 0 }}" type="submit" :disabled="!$file" wire:loading.attr="disabled" wire:target="saveFormat">
                                {{ $active ? 'Reemplazar formato' : 'Guardar formato' }}
                            </x-filament::button>
                        </form>
                    @else
                        <small>Solo lectura. La carga requiere permiso de edición de empresas en Marketing.</small>
                    @endif
                </aside>
                <section class="fm-box fm-preview" wire:key="preview-{{ $type }}-{{ $version }}">
                    <header>
                        <div>
                            <h2>{{ $types[$type] }}</h2>
                            <small>{{ $active ? $active->filename.' · '.$active->updated_at->format('d/m/Y H:i') : 'Vista previa de la hoja activa' }}</small>
                        </div>
                        @if ($active)
                            <a href="{{ route('marketing.formats.preview', $active) }}" target="_blank" rel="noopener" class="fm-open">
                                Ampliar <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="size-4" />
                            </a>
                        @endif
                    </header>
                    @if ($active)
                        <iframe sandbox title="Vista previa de {{ $types[$type] }}" src="{{ route('marketing.formats.preview', [$active, 'v' => basename($active->path)]) }}"></iframe>
                    @else
                        <div class="fm-empty">
                            <x-filament::icon icon="heroicon-o-table-cells" class="size-10" />
                            <strong>Sin formato de {{ mb_strtolower($types[$type]) }}</strong>
                            <span>{{ $type === 'quotation' ? 'Las cotizaciones de esta empresa se descargan con el diseño general.' : 'Aquí verás la hoja activa cuando se guarde el Excel.' }}</span>
                        </div>
                    @endif
                    @if ($type === 'quotation')
                        @if ($active)
                            <small class="fm-ready">Este formato se usa al descargar el Excel de una cotización de esta empresa.</small>
                        @endif
                        @if ($active?->field_map)
                            <details>
                                <summary>Campos reconocidos · {{ $active->field_map['capacity'] }} filas de productos</summary>
                                <p>Datos de la cotización</p>
                                @foreach ($active->field_map['fields'] as $key => $cell)
                                    <code>{{ ucfirst(str_replace('_', ' ', $key)) }} · {{ $cell }}</code>
                                @endforeach
                                <p>Primera fila de productos</p>
                                @foreach ($active->field_map['columns'] as $key => $column)
                                    <code>{{ ucfirst($key) }} · {{ $column }}{{ $active->field_map['first'] }}</code>
                                @endforeach
                            </details>
                        @endif
                        <details>
                            <summary>Cómo preparar una plantilla de cotización</summary>
                            <p>Se reconocen las etiquetas de la hoja activa, las celdas combinadas y el orden de las columnas. Separa los datos del cliente con un encabezado y coloca los valores a la derecha de sus etiquetas. Si hay campos ambiguos, puedes usar una plantilla con los siguientes marcadores, uno por celda.</p>
                            @foreach (['Datos obligatorios' => $guide::REQUIRED, 'Productos · todos en una fila, que se repetirá por producto' => $guide::ITEMS, 'Datos opcionales' => $guide::OPTIONAL] as $title => $keys)
                                <p><strong>{{ $title }}</strong></p>
                                @foreach ($keys as $key) <code>&#123;&#123;{{ $key }}&#125;&#125;</code> @endforeach
                            @endforeach
                            <p>Precio e importe se muestran sin IGV salvo que los encabezados indiquen «con IGV». Elimina los datos de ejemplo y los enlaces externos antes de subir el archivo.</p>
                        </details>
                    @endif
                </section>
            </div>
        @else
            <div class="fm-box">No tienes empresas activas asignadas a Marketing.</div>
        @endif
    </div>
</x-filament-panels::page>
