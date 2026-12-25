<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use Closure;
use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Contracts\View\View;

class HeaderMegamenu extends BaseComponent
{
    private bool $urlProvided;

    public function __construct(
        public string $text,
        public ?string $url = null,
        public bool $active = false,
    ) {
        ConfigValidator::requiredString(['text' => $this->text], 'text');
        $this->urlProvided = $this->url !== null;
        $this->url = ConfigValidator::optionalUrl(['url' => $this->url], 'url');
    }

    public function toggleUrl(): ?string
    {
        if ($this->url !== null) {
            return $this->url;
        }

        return $this->urlProvided ? null : '#';
    }

    public function render(): Closure
    {
        return function (array $data): View {
            $this->rejectArrayAttributes(['items', 'megamenu', 'sections']);

            return $this->componentView('design-laravel-kit::components.header-megamenu')
                ->with($data);
        };
    }
}
