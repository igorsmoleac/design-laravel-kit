<?php

namespace IgorSmoleac\DesignLaravelKit\DTO;

use InvalidArgumentException;

final readonly class NavItemConfig
{
    public ?string $url;

    public function __construct(
        public string $text,
        string $url,
        public bool $active = false,
    ) {
        if (trim($this->text) === '') {
            throw new InvalidArgumentException("Field 'text' must be a non-empty string.");
        }

        $this->url = ConfigValidator::resolveUrl($url, 'url');
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $data = ConfigValidator::normalize($data);

        return new self(
            text: ConfigValidator::requiredString($data, 'text'),
            url: ConfigValidator::requiredUrlValue($data, 'url'),
            active: ConfigValidator::boolean($data, 'active'),
        );
    }
}
