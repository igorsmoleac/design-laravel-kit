<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use Closure;
use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use IgorSmoleac\DesignLaravelKit\DTO\FooterConfig;
use Illuminate\Contracts\View\View;
use Illuminate\View\ComponentSlot;

class Footer extends BaseComponent
{
    protected ?FooterConfig $footerConfig = null;

    private bool $hasLegalLinkContent = false;

    private bool $urlProvided;

    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?string $logo = null,
        public ?string $logoAlt = null,
        public ?string $url = null,
        public ?string $copyright = null,
        public bool $light = false,
        ?bool $urlProvided = null,
    ) {
        $this->urlProvided = $urlProvided ?? $this->url !== null;
        $this->logo = $this->logo === null || $this->logo === '' ? $this->logo : ConfigValidator::logoUrl($this->logo, 'logo');
        $this->url = ConfigValidator::resolveUrl($this->url, 'url');
    }

    public function render(): Closure
    {
        return function (array $data): View {
            $this->rejectArrayAttributes(['sections', 'contacts', 'social', 'social-links', 'legalLinks', 'legal-links']);
            $this->footerConfig = FooterConfig::fromArray([
                'title' => $this->title,
                'subtitle' => $this->subtitle,
                'logo' => $this->logo,
                'logoAlt' => $this->logoAlt,
                'url' => $this->url,
                'copyright' => $this->copyright,
                'light' => $this->light,
            ]);

            $legalLinks = $data['legalLinks'] ?? $data['legal-links'] ?? null;
            $slot = $data['slot'] ?? null;
            $this->hasLegalLinkContent = $this->hasSlotContent($legalLinks) || $this->hasSlotContent($slot);

            return $this->componentView('design-laravel-kit::components.footer')
                ->with($data)
                ->with(['footerConfig' => $this->footerConfig]);
        };
    }

    private function hasSlotContent(mixed $slot): bool
    {
        return $slot instanceof ComponentSlot
            ? $slot->isNotEmpty()
            : trim((string) $slot) !== '';
    }

    public function hasLegalLinks(): bool
    {
        return $this->hasLegalLinkContent;
    }

    public function hasLogo(): bool
    {
        return $this->logo !== null && $this->logo !== '';
    }

    public function hasSubtitle(): bool
    {
        return $this->subtitle !== null;
    }

    public function brandUrl(): ?string
    {
        if ($this->url !== null) {
            return $this->url;
        }

        return $this->urlProvided ? null : '#';
    }

    public function currentYear(): int
    {
        return (int) date('Y');
    }

    public function copyrightText(): string
    {
        return $this->copyright ?? '© ' . $this->currentYear() . ' ' . $this->title;
    }

    public function copyrightClass(): string
    {
        return collect(['mb-0', 'px-3', $this->hasLegalLinks() ? 'pb-4' : 'py-4'])
            ->filter()
            ->implode(' ');
    }

    public function wrapperClass(): string
    {
        return collect(['it-footer', $this->light ? 'theme-light' : null])
            ->filter()
            ->implode(' ');
    }
}
