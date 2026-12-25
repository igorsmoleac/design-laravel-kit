<?php

namespace IgorSmoleac\DesignLaravelKit\DTO;

final readonly class CenterConfig
{
    public ?string $title;

    public ?string $logo;

    public ?string $url;

    public ?string $searchUrl;

    public function __construct(
        ?string $title = null,
        public ?string $tagline = null,
        ?string $logo = null,
        public ?string $logoAlt = null,
        ?string $url = null,
        ?string $searchUrl = null,
        public bool $small = false,
        public bool $light = false,
    ) {
        $this->title = $title === '' ? null : $title;
        $this->logo = $logo === null || $logo === '' ? $logo : ConfigValidator::logoUrl($logo, 'logo');
        $this->url = ConfigValidator::resolveUrl($url, 'url');
        $this->searchUrl = ConfigValidator::resolveUrl($searchUrl, 'searchUrl');
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $data = ConfigValidator::normalize($data);

        return new self(
            title: ConfigValidator::optionalString($data, 'title'),
            tagline: ConfigValidator::optionalString($data, 'tagline'),
            logo: ConfigValidator::optionalString($data, 'logo'),
            logoAlt: ConfigValidator::optionalString($data, 'logoAlt'),
            url: ConfigValidator::optionalString($data, 'url'),
            searchUrl: ConfigValidator::optionalString($data, 'searchUrl'),
            small: ConfigValidator::boolean($data, 'small'),
            light: ConfigValidator::boolean($data, 'light'),
        );
    }
}
