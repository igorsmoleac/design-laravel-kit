<{{ $tagName }}
    {{ $attributes->class([$cssClass]) }}
    @if ($isLink())
        @if ($href !== null)
            href="{{ $href }}"
        @endif
        @if ($isDisabled())
            aria-disabled="true"
            tabindex="-1"
        @endif
    @else
        type="{{ $type }}"
        @if ($isDisabled())
            disabled
            aria-disabled="true"
        @endif
    @endif
    @if ($loading)
        aria-busy="true"
    @endif
>
    @if ($loading)
        <span class="dlk-spinner-inline" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</{{ $tagName }}>
