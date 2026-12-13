<?php

declare(strict_types=1);

namespace DocumentValidation\Specification;

use DocumentValidation\Document;

/**
 * A document rule that can be combined with other rules into a tenant policy:
 * `$a->and($b)`, `$a->or($b)`, `$a->not()`, plus `Conditional` for "if it's this kind of document, then ...".
 *
 * Implementations must keep these three consistent:
 * - isSatisfiedBy(): does the document pass
 * - whyNotSatisfiedBy(): error messages, empty exactly when the document passes
 * - describe(): short text of what the rule requires (used in not() errors and when printing policies)
 */
interface Specification
{
    public function isSatisfiedBy(Document $document): bool;

    /**
     * @return list<string> error messages for the uploader, empty if the document passes
     */
    public function whyNotSatisfiedBy(Document $document): array;

    /** Readable description of the requirement, e.g. "content is at most 200 bytes". */
    public function describe(): string;

    public function and(Specification $other): Specification;

    public function or(Specification $other): Specification;

    public function not(): Specification;
}
