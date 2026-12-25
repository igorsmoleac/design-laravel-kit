<?php

namespace IgorSmoleac\DesignLaravelKit\DTO;

use InvalidArgumentException;

final readonly class LegalLinkConfig
{
    public ?string $url;

    public function __construct(
        string $url,
        public string $text,
        public ?string $dataElement = null,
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
            url: ConfigValidator::requiredUrlValue($data, 'url'),
            text: ConfigValidator::requiredString($data, 'text'),
            dataElement: ConfigValidator::optionalString($data, 'dataElement'),
        );
    }
}
