<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Contracts\View\View;

class FooterSection extends BaseComponent
{
    private bool $urlProvided;

    public function __construct(
        public string $title,
        public ?string $url = null,
    ) {
        ConfigValidator::requiredString(['title' => $this->title], 'title');
        $this->urlProvided = $this->url !== null;
        $this->url = ConfigValidator::optionalUrl(['url' => $this->url], 'url');
    }

    public function hasLink(): bool
    {
        return $this->urlProvided;
    }

    public function render(): View
    {
        return $this->componentView('design-laravel-kit::components.footer-section');
    }
}
