<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Contracts\View\View;

class Card extends BaseComponent
{
    private bool $hrefProvided;

    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public ?string $image = null,
        public ?string $imageAlt = null,
        public ?string $href = null,
        public bool $big = false,
        public bool $teaser = false,
        public int $headingLevel = 3,
    ) {
        $this->hrefProvided = $this->href !== null;
        $this->href = ConfigValidator::optionalUrl(['href' => $this->href], 'href');

        if ($this->image !== null) {
            $this->image = ConfigValidator::logoUrl($this->image, 'image');
        }
    }

    public function headingTag(): string
    {
        $level = $this->headingLevel;

        if ($level < 2 || $level > 6) {
            $level = 3;
        }

        return 'h' . $level;
    }

    public function render(): View
    {
        if ($this->hrefProvided && $this->title === null) {
            throw new \InvalidArgumentException(
                'Card: `href` requires `title` — the link is rendered as a stretched-link inside the heading. '
                . 'Either pass a `title`, or omit `href`.'
            );
        }

        return $this->componentView('design-laravel-kit::components.card');
    }

    public function hasLink(): bool
    {
        return $this->hrefProvided;
    }

    public function wrapperClass(): string
    {
        return collect(['card-wrapper', $this->teaser ? 'card-teaser-wrapper' : null])
            ->filter()
            ->implode(' ');
    }

    public function cardClass(): string
    {
        return collect([
            'card',
            $this->image !== null ? 'card-img no-after' : null,
            $this->big ? 'card-big' : null,
            $this->teaser ? 'card-teaser' : null,
        ])->filter()
            ->implode(' ');
    }

    public function imageAltText(): string
    {
        return $this->imageAlt ?? '';
    }
}
