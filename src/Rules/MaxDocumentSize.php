<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\Document;
use DocumentValidation\Specification\AbstractSpecification;
use InvalidArgumentException;

/**
 * Limits the content size. Counted in bytes on purpose, not characters, since the limit is about storage.
 */
final class MaxDocumentSize extends AbstractSpecification
{
    public function __construct(private readonly int $maxBytes)
    {
        if ($maxBytes < 1) {
            throw new InvalidArgumentException('Maximum document size must be at least 1 byte.');
        }
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        $size = $document->sizeInBytes();
        if ($size <= $this->maxBytes) {
            return [];
        }

        return [sprintf('Document size of %d bytes exceeds the maximum of %d bytes.', $size, $this->maxBytes)];
    }

    public function describe(): string
    {
        return sprintf('content is at most %d bytes', $this->maxBytes);
    }
}
