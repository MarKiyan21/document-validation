<?php

declare(strict_types=1);

namespace DocumentValidation\Tenant;

use DocumentValidation\Specification\Specification;

/**
 * Source of tenant policies, one specification per tenant. The in-memory implementation is used by the
 * example and the tests; in production the policies would be built from stored tenant settings.
 */
interface TenantPolicies
{
    /**
     * @throws UnknownTenant if the tenant has no policy configured
     */
    public function policyFor(string $tenantId): Specification;
}
