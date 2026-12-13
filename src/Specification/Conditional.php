<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * If the document matches `when` it has to satisfy `then`, otherwise `otherwise`. Handy when the rules
 * depend on the document type.
 *
 * The same thing can be written as `(X and Y) or (not X and Z)`, but then the error lists both branches,
 * including "must not be X", which is useless for the uploader. Here the condition only selects a branch
 * and we report reasons from that branch only.
 */
final class Conditional extends AbstractSpecification
{
    private readonly Specification $otherwise;

    public function __construct(
        private readonly Specification $when,
        private readonly Specification $then,
        ?Specification $otherwise = null,
    ) {
        $this->otherwise = $otherwise ?? new AnyDocument();
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        return $this->when->isSatisfiedBy($document)
            ? $this->then->whyNotSatisfiedBy($document)
            : $this->otherwise->whyNotSatisfiedBy($document);
    }

    public function describe(): string
    {
        return sprintf(
            '(if %s then %s otherwise %s)',
            $this->when->describe(),
            $this->then->describe(),
            $this->otherwise->describe(),
        );
    }
}
