<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * At least one alternative must pass.
 *
 * On failure we return a single message instead of one error per alternative. Separate errors would look
 * like "fix all of these", while fixing any one alternative is enough. The message lists the alternatives
 * numbered, each with its own reasons.
 */
final class AnyOf extends AbstractSpecification
{
    /** @var list<Specification> */
    private readonly array $alternatives;

    public function __construct(Specification $first, Specification ...$more)
    {
        $this->alternatives = [$first, ...array_values($more)];
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        $explained = [];
        foreach ($this->alternatives as $number => $alternative) {
            $reasons = $alternative->whyNotSatisfiedBy($document);
            if ($reasons === []) {
                return [];
            }
            $explained[] = sprintf('(%d) %s', $number + 1, implode(' ', $reasons));
        }

        return [sprintf('None of the alternatives is met; fix one of them: %s', implode(' ', $explained))];
    }

    public function describe(): string
    {
        return '(' . implode(' or ', array_map(static fn (Specification $one): string => $one->describe(), $this->alternatives)) . ')';
    }

    /** Keep chained or() calls flat so all alternatives are numbered as one list. */
    public function or(Specification $other): Specification
    {
        return new self(...$this->alternatives, ...[$other]);
    }
}
