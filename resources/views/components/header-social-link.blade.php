<li {{ $attributes }}>
    <a @if ($config()->url !== null)href="{{ $config()->url }}"@endif aria-label="{{ $config()->label }}" target="_blank" rel="noopener noreferrer">
        <x-italia::icon :name="$config()->icon" />
    </a>
</li>
