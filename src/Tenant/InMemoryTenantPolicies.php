<?php

declare(strict_types=1);

namespace DocumentValidation\Tenant;

use DocumentValidation\Specification\Specification;
use InvalidArgumentException;

/**
 * In-memory policy registry. Immutable, withPolicy() returns a new instance.
 *
 * One policy per tenant: calling withPolicy() again for the same tenant replaces the old one, so combine
 * the rules with and()/or() beforehand. To accept everything, register AnyDocument explicitly.
 */
final class InMemoryTenantPolicies implements TenantPolicies
{
    /**
     * @param array<string, Specification> $policies keyed by tenant id
     */
    public function __construct(private readonly array $policies = [])
    {
    }

    public function withPolicy(string $tenantId, Specification $policy): self
    {
        if (trim($tenantId) === '') {
            throw new InvalidArgumentException('Tenant id must not be blank.');
        }

        return new self([...$this->policies, $tenantId => $policy]);
    }

    public function policyFor(string $tenantId): Specification
    {
        return $this->policies[$tenantId] ?? throw UnknownTenant::withId($tenantId);
    }
}
