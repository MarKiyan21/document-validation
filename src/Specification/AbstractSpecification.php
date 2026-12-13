<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * Base class for specifications. Provides and()/or()/not() and derives isSatisfiedBy() from
 * whyNotSatisfiedBy(), so the verdict and the reasons can't get out of sync.
 * Subclasses only need to implement whyNotSatisfiedBy() and describe().
 */
abstract class AbstractSpecification implements Specification
{
    final public function isSatisfiedBy(Document $document): bool
    {
        return $this->whyNotSatisfiedBy($document) === [];
    }

    public function and(Specification $other): Specification
    {
        return new AllOf($this, $other);
    }

    public function or(Specification $other): Specification
    {
        return new AnyOf($this, $other);
    }

    public function not(): Specification
    {
        return new Not($this);
    }
}
