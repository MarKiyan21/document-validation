<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * All parts must pass. We don't stop at the first failure: reasons from every failing part are collected
 * in order, so the user sees all the problems at once.
 */
final class AllOf extends AbstractSpecification
{
    /** @var list<Specification> */
    private readonly array $parts;

    public function __construct(Specification $first, Specification ...$more)
    {
        $this->parts = [$first, ...array_values($more)];
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        $reasons = [];
        foreach ($this->parts as $part) {
            $reasons = [...$reasons, ...$part->whyNotSatisfiedBy($document)];
        }

        return $reasons;
    }

    public function describe(): string
    {
        return '(' . implode(' and ', array_map(static fn (Specification $part): string => $part->describe(), $this->parts)) . ')';
    }

    /** Keep chained and() calls flat instead of nesting AllOf inside AllOf. */
    public function and(Specification $other): Specification
    {
        return new self(...$this->parts, ...[$other]);
    }
}
