<?php

declare(strict_types=1);

namespace DocumentValidation;

use InvalidArgumentException;

/**
 * Uploaded document. Immutable value object, rules only read from it.
 */
final class Document
{
    /**
     * @param array<string, mixed> $metadata metadata fields by name
     */
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $content,
        public readonly array $metadata = [],
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Document id must not be blank.');
        }
        if (trim($tenantId) === '') {
            throw new InvalidArgumentException('Tenant id must not be blank.');
        }
    }

    /** Content size in bytes, not characters: storage limits are byte-based. */
    public function sizeInBytes(): int
    {
        return strlen($this->content);
    }
}
