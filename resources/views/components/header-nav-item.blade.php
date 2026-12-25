@if ($dropdown)
    <li class="nav-item dropdown" {{ $attributes }}>
        <a class="nav-link dropdown-toggle"@if ($config()->url !== null) href="{{ $config()->url }}"@endif role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span>{{ $config()->text }}</span>
            <x-italia::icon name="it-expand" />
        </a>
        <div class="dropdown-menu">
            <div class="link-list-wrapper">
                <ul class="link-list">{{ $slot }}</ul>
            </div>
        </div>
    </li>
@else
    <li class="nav-item" {{ $attributes }}>
        <a
            class="nav-link{{ $config()->active ? ' active' : '' }}"
            @if ($config()->url !== null)
                href="{{ $config()->url }}"
            @endif
            @if ($config()->active) aria-current="page" @endif
        ><span>{{ $config()->text }}</span></a>
    </li>
@endif
