<li class="list-inline-item" {{ $attributes }}>
    <a
        @if ($config()->url !== null)
            href="{{ $config()->url }}"
        @endif
        @if ($config()->dataElement !== null) data-element="{{ $config()->dataElement }}" @endif
    >{{ $config()->text }}</a>
</li>
