<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * Accepts any document. Use it when a tenant really should accept everything; a tenant without any policy
 * is treated as misconfigured (UnknownTenant), not as "accept all".
 */
final class AnyDocument extends AbstractSpecification
{
    public function whyNotSatisfiedBy(Document $document): array
    {
        return [];
    }

    public function describe(): string
    {
        return 'any document';
    }
}
