<?php

declare(strict_types=1);

namespace DocumentValidation\Tenant;

use RuntimeException;

/**
 * Thrown when a document belongs to a tenant without a configured policy. That's a configuration problem,
 * not a problem with the document, so it isn't reported as a validation error. The document isn't
 * silently accepted either.
 */
final class UnknownTenant extends RuntimeException
{
    public static function withId(string $tenantId): self
    {
        return new self(sprintf('No validation policy is configured for tenant "%s".', $tenantId));
    }
}
