<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * Negation: passes when the inner specification fails.
 *
 * If not() fails, the inner spec passed and has no reasons to give, so the message is built from its
 * describe() instead, e.g. 'Document must not match: metadata field "status" is "archived".'
 */
final class Not extends AbstractSpecification
{
    public function __construct(private readonly Specification $inner)
    {
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        if (!$this->inner->isSatisfiedBy($document)) {
            return [];
        }

        return [sprintf('Document must not match: %s.', $this->inner->describe())];
    }

    public function describe(): string
    {
        return sprintf('not (%s)', $this->inner->describe());
    }

    /** Double negation collapses back to the original spec, which also gives more precise errors. */
    public function not(): Specification
    {
        return $this->inner;
    }
}
