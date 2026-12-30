<div class="mk-talk" wire:key="discussion-{{ $this->commentTarget }}">
    <label class="mk-topic">
        <span>Recurso</span>
        <select wire:model.live="commentField">
            <option value="">Todos los recursos</option>
            @foreach ($fields as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @error('commentField') <p class="mk-talk-error" role="alert">{{ $message }}</p> @enderror
    <div class="mk-switch">
        <button type="button" aria-pressed="{{ $this->showResolved ? 'false' : 'true' }}" wire:click="$set('showResolved', false)">
            Pendientes <span>{{ $open }}</span>
        </button>
        <button type="button" aria-pressed="{{ $this->showResolved ? 'true' : 'false' }}" wire:click="$set('showResolved', true)">
            Resueltos <span>{{ $resolved }}</span>
        </button>
        <button type="button" title="Actualizar comentarios" aria-label="Actualizar comentarios" wire:click="$refresh">
            <x-filament::icon icon="heroicon-o-arrow-path" />
        </button>
    </div>
    @if (! $this->showResolved)
        <div class="mk-write" wire:key="new-comment" x-data>
            <textarea wire:model="commentBody" rows="2" maxlength="1000" aria-label="Nuevo comentario"
                placeholder="¿Qué necesita revisar el equipo?"
                x-on:keydown.ctrl.enter.prevent="$wire.publishComment()" x-on:keydown.meta.enter.prevent="$wire.publishComment()"></textarea>
            @error('commentBody') <p class="mk-talk-error" role="alert">{{ $message }}</p> @enderror
            <div class="mk-send">
                <small>{{ $this->commentField ? 'Mínimo 10 caracteres' : 'Elige un recurso para comentar' }}</small>
                <button type="button" wire:click="publishComment" wire:loading.attr="disabled" @disabled(! $this->commentField)>Comentar</button>
            </div>
        </div>
    @endif

    @forelse ($threads as $thread)
        <article class="mk-thread" wire:key="thread-{{ $thread->id }}-{{ (int) $thread->isResolved() }}"
            x-data="{ replying: false }" x-on:marketing-replied.window="if ($event.detail.id === {{ $thread->id }}) replying = false">
            <div class="mk-thread-top">
                <span>{{ $fields[$thread->field] ?? 'Recurso anterior' }}</span>
                @if ($thread->isResolved())
                    <button type="button" wire:click="setCommentResolved({{ $thread->id }}, false)" wire:loading.attr="disabled">
                        <x-filament::icon icon="heroicon-o-arrow-uturn-left" /> Reabrir
                    </button>
                @else
                    <button type="button" class="mk-check" title="Marcar como resuelto" wire:click="setCommentResolved({{ $thread->id }}, true)" wire:loading.attr="disabled">
                        <x-filament::icon icon="heroicon-o-check" /> Resolver
                    </button>
                @endif
            </div>
            @foreach (collect([$thread])->concat($thread->replies) as $entry)
                @php
                    $name = $entry->author?->name ?? 'Usuario no disponible';
                    $avatar = $entry->author?->getFilamentAvatarUrl();
                @endphp
                <div class="mk-message {{ $entry->parent_id ? 'mk-reply' : '' }}" wire:key="message-{{ $entry->id }}">
                    <span class="mk-face" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                        @if ($avatar)<img alt="" src="{{ $avatar }}" loading="lazy" x-on:error="$el.hidden = true">@endif
                    </span>
                    <div>
                        <header>
                            <strong>{{ $name }}</strong>
                            <time datetime="{{ $entry->created_at->toAtomString() }}" title="{{ $entry->created_at->format('d/m/Y H:i') }}">{{ $entry->created_at->isCurrentMinute() ? 'Ahora' : $entry->created_at->locale('es')->diffForHumans() }}</time>
                        </header>
                        <p>{{ $entry->body }}</p>
                    </div>
                </div>
            @endforeach
            @if ($thread->isResolved())
                <small class="mk-done"><x-filament::icon icon="heroicon-m-check-circle" /> Resuelto por {{ $thread->resolvedBy?->name ?? 'Usuario' }} · {{ $thread->resolved_at->format('d/m/Y H:i') }}</small>
            @else
                <button class="mk-answer" type="button" x-show="!replying" x-on:click="replying = true; $nextTick(() => $refs.reply.focus())">
                    <x-filament::icon icon="heroicon-o-arrow-uturn-left" /> Responder
                </button>
                <div class="mk-write" x-show="replying" x-cloak>
                    <textarea x-ref="reply" wire:model="replyBodies.{{ $thread->id }}" maxlength="1000" rows="2"
                        placeholder="Escribe una respuesta…" aria-label="Respuesta a {{ $thread->author?->name }}"
                        x-on:keydown.ctrl.enter.prevent="$wire.postReply({{ $thread->id }})"
                        x-on:keydown.meta.enter.prevent="$wire.postReply({{ $thread->id }})"></textarea>
                    @error('replyBodies.'.$thread->id) <p class="mk-talk-error" role="alert">{{ $message }}</p> @enderror
                    <div class="mk-send">
                        <button type="button" x-on:click="replying = false; $wire.$set('replyBodies.{{ $thread->id }}', '', false)">Cancelar</button>
                        <button type="button" wire:click="postReply({{ $thread->id }})" wire:loading.attr="disabled">Enviar</button>
                    </div>
                </div>
            @endif
        </article>
    @empty
        <div class="mk-quiet" role="status">
            <x-filament::icon :icon="$this->showResolved ? 'heroicon-o-check-circle' : 'heroicon-o-chat-bubble-left-right'" />
            <strong>{{ $this->showResolved ? 'Aún no hay comentarios resueltos' : 'Sin comentarios pendientes' }}</strong>
            <p>{{ $this->showResolved ? 'Aquí podrás revisar y reabrir las conversaciones resueltas.' : 'Los comentarios nuevos aparecerán aquí.' }}</p>
        </div>
    @endforelse
    @if ($count > 8)
        <nav class="mk-pages" aria-label="Páginas de comentarios">
            <button type="button" @disabled($page === 1) wire:click="$set('threadPage', {{ $page - 1 }})">Anterior</button>
            <span>{{ $page }} / {{ ceil($count / 8) }}</span>
            <button type="button" @disabled($page * 8 >= $count) wire:click="$set('threadPage', {{ $page + 1 }})">Siguiente</button>
        </nav>
    @endif
</div>
