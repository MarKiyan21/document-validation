<?php

declare(strict_types=1);

namespace DocumentValidation;

/**
 * Result of validating a document. Valid if and only if there are no errors.
 */
final class ValidationResult
{
    public readonly bool $isValid;

    /**
     * @param list<string> $errors
     */
    private function __construct(public readonly array $errors)
    {
        $this->isValid = $errors === [];
    }

    public static function valid(): self
    {
        return new self([]);
    }

    /**
     * @param array<array-key, string> $errors reasons returned by the policy, empty means valid
     */
    public static function fromErrors(array $errors): self
    {
        return new self(array_values($errors));
    }
}
