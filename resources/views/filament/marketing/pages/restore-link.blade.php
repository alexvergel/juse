<div class="mk-history">
    <h3>{{ $name }}</h3>
    <p>Solo se modificará el enlace de {{ $label }}. El cambio quedará registrado en el historial.</p>
    <dl>
        <div><dt>Enlace actual</dt><dd>{{ $current ?? 'Sin enlace' }}</dd></div>
        <div><dt>Enlace que se recuperará</dt><dd>{{ $previous }}</dd></div>
    </dl>
</div>
