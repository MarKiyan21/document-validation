<?php

declare(strict_types=1);

namespace DocumentValidation;

use DocumentValidation\Tenant\TenantPolicies;
use DocumentValidation\Tenant\UnknownTenant;

/**
 * Picks the policy of the document's tenant and turns its failure reasons into a ValidationResult.
 */
final class DocumentValidator
{
    public function __construct(private readonly TenantPolicies $policies)
    {
    }

    /**
     * @throws UnknownTenant if no policy is configured for the document's tenant
     */
    public function validate(Document $document): ValidationResult
    {
        return ValidationResult::fromErrors(
            $this->policies->policyFor($document->tenantId)->whyNotSatisfiedBy($document),
        );
    }
}
