<?php

namespace IgorSmoleac\DesignLaravelKit\Components;

use IgorSmoleac\DesignLaravelKit\DTO\ConfigValidator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\ComponentSlot;

abstract class BaseComponent extends Component
{
    /**
     * Monotonic sequence shared by all generated component ids in the process.
     */
    private static int $idSequence = 0;

    /**
     * Cached unique identifier, resolved once per component instance.
     */
    protected ?string $uid = null;

    /**
     * Prefix for generated HTML ids, configurable via design-laravel-kit.id_prefix.
     */
    public static function idPrefix(): string
    {
        return (string) config('design-laravel-kit.id_prefix', 'dlk');
    }

    protected function componentView(string $viewName): View
    {
        return view()->make($viewName);
    }

    /** @param list<string> $names */
    protected function rejectArrayAttributes(array $names): void
    {
        foreach ($names as $name) {
            if (is_array($this->attributes?->get($name))) {
                throw new \InvalidArgumentException(
                    "The '{$name}' array attribute is no longer supported; use named Blade slots."
                );
            }
        }
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    protected function slotAttributes(array $data, string $name): ?array
    {
        $slot = $data[$name] ?? null;

        if (! $slot instanceof ComponentSlot) {
            return null;
        }

        $attributes = $slot->attributes->all();

        foreach ($attributes as $attribute => $value) {
            if (is_array($value)) {
                throw new \InvalidArgumentException(
                    "Slot '{$name}' attribute '{$attribute}' must be a named scalar value, not an array."
                );
            }

            if (is_string($value)) {
                $attributes[$attribute] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return $attributes;
    }

    /** @param array<string, mixed> $attributes */
    protected function urlProvided(array $attributes, string $field): bool
    {
        $normalized = ConfigValidator::normalize($attributes);
        $providedField = $field . 'Provided';

        if (array_key_exists($providedField, $normalized)) {
            return ConfigValidator::boolean($normalized, $providedField);
        }

        return ($normalized[$field] ?? null) !== null;
    }

    /* ------------------------------------------------------------------
     |  Unique identifiers
     | ----------------------------------------------------------------- */

    /**
     * Unique id for the root element: explicit attribute wins, otherwise
     * derived from the field name, otherwise generated from the class name.
     */
    public function id(): string
    {
        if ($this->uid !== null) {
            return $this->uid;
        }

        $explicit = $this->attributes?->get('id');

        if ($explicit !== null && $explicit !== '') {
            return $this->uid = (string) $explicit;
        }

        return $this->uid = $this->buildBaseId();
    }

    /**
     * Builds a unique ID for this component instance.
     *
     * The monotonic sequence is shared by all component subclasses and cannot be
     * reused when PHP recycles memory from destroyed objects. IDs remain unique
     * within the process but are not stable or guaranteed unique across requests.
     */
    protected function buildBaseId(): string
    {
        $seed = $this->idSeed();
        $sequence = ++self::$idSequence;

        if ($seed !== null && $seed !== '') {
            return static::idPrefix() . '-' . $this->slugifyId($seed) . '-' . $sequence;
        }

        return static::idPrefix() . '-' . Str::kebab(class_basename(static::class)) . '-' . $sequence;
    }

    /**
     * Source value used to derive the unique id (usually the field name).
     * Form components should override this to return their name property.
     */
    protected function idSeed(): ?string
    {
        return $this->attributes?->get('name');
    }

    protected function slugifyId(string $seed): string
    {
        return trim(str_replace(['[', ']'], '-', $seed), '-');
    }
}
