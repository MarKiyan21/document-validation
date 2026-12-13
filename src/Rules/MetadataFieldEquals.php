<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\Document;
use DocumentValidation\Specification\AbstractSpecification;
use InvalidArgumentException;

/**
 * Checks that a metadata field holds exactly the given value. Comparison is strict, so int 1 is not "1".
 *
 * Works as a standalone rule ("status must be draft"), but mostly it's meant to be used as a condition,
 * e.g. "if documentType is invoice then ..." or "not archived".
 */
final class MetadataFieldEquals extends AbstractSpecification
{
    public function __construct(private readonly string $field, private readonly string $value)
    {
        if (trim($field) === '') {
            throw new InvalidArgumentException('Metadata field name must not be blank.');
        }
        if (trim($value) === '') {
            throw new InvalidArgumentException('The expected metadata value must not be blank.');
        }
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        if (($document->metadata[$this->field] ?? null) === $this->value) {
            return [];
        }

        return [sprintf('Metadata field "%s" must be "%s".', $this->field, $this->value)];
    }

    public function describe(): string
    {
        return sprintf('metadata field "%s" is "%s"', $this->field, $this->value);
    }
}
