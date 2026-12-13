<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\Document;
use DocumentValidation\Specification\AbstractSpecification;
use InvalidArgumentException;

/**
 * Requires a value for every listed metadata field. Missing key, null, blank string and empty array all
 * count as missing; 0, false and "0" are valid values. All missing fields are reported in one message.
 */
final class RequiredMetadataFields extends AbstractSpecification
{
    /** @var list<string> */
    private readonly array $fields;

    /**
     * @param list<string> $fields
     */
    public function __construct(array $fields)
    {
        if ($fields === []) {
            throw new InvalidArgumentException('At least one required metadata field must be given.');
        }
        foreach ($fields as $field) {
            if (trim($field) === '') {
                throw new InvalidArgumentException('Metadata field names must not be blank.');
            }
        }
        $this->fields = array_values(array_unique($fields));
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        $missing = array_values(array_filter(
            $this->fields,
            static fn (string $field): bool => !self::hasValue($document->metadata, $field),
        ));
        if ($missing === []) {
            return [];
        }

        return [sprintf('Missing required metadata field(s): %s.', implode(', ', $missing))];
    }

    public function describe(): string
    {
        return sprintf('metadata field(s) %s are filled in', implode(', ', $this->fields));
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private static function hasValue(array $metadata, string $field): bool
    {
        if (!array_key_exists($field, $metadata)) {
            return false;
        }
        $value = $metadata[$field];

        return match (true) {
            $value === null, $value === [] => false,
            is_string($value) => trim($value) !== '',
            default => true,
        };
    }
}
