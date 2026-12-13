<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use DocumentValidation\Document;
use DocumentValidation\DocumentValidator;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\RequiredMetadataFields;
use DocumentValidation\Specification\AbstractSpecification;
use DocumentValidation\Specification\AnyDocument;
use DocumentValidation\Specification\Conditional;
use DocumentValidation\Tenant\InMemoryTenantPolicies;
use DocumentValidation\Tenant\UnknownTenant;
use PHPUnit\Framework\TestCase;

final class DocumentValidatorTest extends TestCase
{
    private DocumentValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new DocumentValidator(
            (new InMemoryTenantPolicies())
                ->withPolicy('tenant-1', (new MaxDocumentSize(10))->and(new Conditional(
                    when: new MetadataFieldEquals('documentType', 'invoice'),
                    then: new RequiredMetadataFields(['invoiceNumber']),
                    otherwise: new RequiredMetadataFields(['author']),
                )))
                ->withPolicy('tenant-2', new AnyDocument()),
        );
    }

    public function testUsesThePolicyOfTheDocumentsTenantAndReportsEveryProblem(): void
    {
        $result = $this->validator->validate(new Document('d', 'tenant-1', 'far too long content'));

        self::assertFalse($result->isValid);
        self::assertSame([
            'Document size of 20 bytes exceeds the maximum of 10 bytes.',
            'Missing required metadata field(s): author.',
        ], $result->errors);
    }

    public function testAValidDocumentGivesAValidResult(): void
    {
        $invoice = new Document('d', 'tenant-1', 'short', ['documentType' => 'invoice', 'invoiceNumber' => 'INV-1']);

        $result = $this->validator->validate($invoice);

        self::assertTrue($result->isValid);
        self::assertSame([], $result->errors);
    }

    public function testTheSameDocumentPassesForAnotherTenant(): void
    {
        self::assertTrue($this->validator->validate(new Document('d', 'tenant-2', 'far too long content'))->isValid);
    }

    public function testAnUnknownTenantIsReportedNotSilentlyAccepted(): void
    {
        $this->expectException(UnknownTenant::class);

        $this->validator->validate(new Document('d', 'tenant-4', 'x'));
    }

    public function testANewSpecificationNeedsNoChangeInTheValidatorAndComposesLikeAnyOther(): void
    {
        $evenLength = new class () extends AbstractSpecification {
            public function whyNotSatisfiedBy(Document $document): array
            {
                return strlen($document->content) % 2 === 0 ? [] : ['Content length must be even.'];
            }

            public function describe(): string
            {
                return 'content length is even';
            }
        };
        $validator = new DocumentValidator(
            (new InMemoryTenantPolicies())->withPolicy('tenant-5', $evenLength->or(new MaxDocumentSize(2))),
        );

        self::assertTrue($validator->validate(new Document('d', 'tenant-5', 'ab'))->isValid);
        self::assertSame(
            ['None of the alternatives is met; fix one of them: (1) Content length must be even.'
                . ' (2) Document size of 3 bytes exceeds the maximum of 2 bytes.'],
            $validator->validate(new Document('d', 'tenant-5', 'odd'))->errors,
        );
    }
}
