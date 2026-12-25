<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use Closure;
use IgorSmoleac\DesignLaravelKit\DTO\CenterConfig;
use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Contracts\View\View;
use Illuminate\View\ComponentSlot;

class HeaderCenter extends BaseComponent
{
    protected ?CenterConfig $centerConfig = null;

    private bool $socialLinksPresent = false;

    private bool $urlProvided;

    private bool $searchUrlProvided;

    public function __construct(
        public ?string $title = null,
        public ?string $tagline = null,
        public ?string $logo = null,
        public ?string $logoAlt = null,
        public ?string $url = null,
        public ?string $searchUrl = null,
        public bool $small = false,
        public bool $light = false,
        ?bool $urlProvided = null,
        ?bool $searchUrlProvided = null,
    ) {
        $this->urlProvided = $urlProvided ?? $this->url !== null;
        $this->searchUrlProvided = $searchUrlProvided ?? $this->searchUrl !== null;
        $this->logo = $this->logo === null || $this->logo === '' ? $this->logo : ConfigValidator::logoUrl($this->logo, 'logo');
        $this->url = ConfigValidator::resolveUrl($this->url, 'url');
        $this->searchUrl = ConfigValidator::resolveUrl($this->searchUrl, 'searchUrl');
    }

    public function render(): Closure
    {
        return function (array $data): View {
            $this->rejectArrayAttributes(['socialLinks', 'social-links']);
            $this->centerConfig = CenterConfig::fromArray([
                'title' => $this->title,
                'tagline' => $this->tagline,
                'logo' => $this->logo,
                'logoAlt' => $this->logoAlt,
                'url' => $this->url,
                'searchUrl' => $this->searchUrl,
                'small' => $this->small,
                'light' => $this->light,
            ]);

            $social = $data['socialLinks'] ?? $data['social-links'] ?? $data['social'] ?? null;
            $slot = $data['slot'] ?? null;
            $this->socialLinksPresent = $this->hasContent($social) || $this->hasContent($slot);

            return $this->componentView('design-laravel-kit::components.header-center')
                ->with($data)
                ->with(['centerConfig' => $this->centerConfig]);
        };
    }

    private function hasContent(mixed $slot): bool
    {
        return $slot instanceof ComponentSlot
            ? $slot->isNotEmpty()
            : trim((string) $slot) !== '';
    }

    public function hasTagline(): bool
    {
        return $this->tagline !== null;
    }

    public function hasLogo(): bool
    {
        return $this->logo !== null && $this->logo !== '';
    }

    public function hasSocialLinks(): bool
    {
        return $this->socialLinksPresent;
    }

    public function hasSearch(): bool
    {
        return $this->searchUrlProvided;
    }

    public function brandUrl(): ?string
    {
        if ($this->url !== null) {
            return $this->url;
        }

        return $this->urlProvided ? null : '#';
    }

    public function wrapperClass(): string
    {
        return collect([
            'it-header-center-wrapper',
            $this->small ? 'it-small-header' : null,
            $this->light ? 'theme-light' : null,
        ])->filter()->implode(' ');
    }
}
