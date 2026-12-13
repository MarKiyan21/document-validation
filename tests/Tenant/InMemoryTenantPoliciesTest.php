<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Tenant;

use DocumentValidation\Document;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\RequiredMetadataFields;
use DocumentValidation\Specification\AnyDocument;
use DocumentValidation\Tenant\InMemoryTenantPolicies;
use DocumentValidation\Tenant\UnknownTenant;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InMemoryTenantPoliciesTest extends TestCase
{
    public function testReturnsThePolicyOfTheGivenTenant(): void
    {
        $small = new MaxDocumentSize(3);
        $authored = new RequiredMetadataFields(['author']);
        $policies = (new InMemoryTenantPolicies())->withPolicy('tenant-1', $small)->withPolicy('tenant-2', $authored);

        self::assertSame($small, $policies->policyFor('tenant-1'));
        self::assertSame($authored, $policies->policyFor('tenant-2'));
    }

    public function testAcceptingEverythingIsAnExplicitPolicy(): void
    {
        $policies = (new InMemoryTenantPolicies())->withPolicy('tenant-1', new AnyDocument());

        self::assertTrue($policies->policyFor('tenant-1')->isSatisfiedBy(new Document('d', 'tenant-1', '')));
    }

    public function testAnUnknownTenantIsAnErrorNotAPass(): void
    {
        $this->expectException(UnknownTenant::class);
        $this->expectExceptionMessage('No validation policy is configured for tenant "tenant-4".');

        (new InMemoryTenantPolicies())->policyFor('tenant-4');
    }

    public function testWithPolicyLeavesTheOriginalUnchanged(): void
    {
        $empty = new InMemoryTenantPolicies();
        $empty->withPolicy('tenant-1', new AnyDocument());

        $this->expectException(UnknownTenant::class);
        $empty->policyFor('tenant-1');
    }

    public function testASecondPolicyReplacesTheFirst(): void
    {
        $second = new MaxDocumentSize(1);
        $policies = (new InMemoryTenantPolicies())
            ->withPolicy('tenant-1', new AnyDocument())
            ->withPolicy('tenant-1', $second);

        self::assertSame($second, $policies->policyFor('tenant-1'));
    }

    public function testRefusesABlankTenantId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InMemoryTenantPolicies())->withPolicy(' ', new AnyDocument());
    }
}
