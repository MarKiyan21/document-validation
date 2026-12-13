<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Specification;

use DocumentValidation\Document;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\RequiredMetadataFields;
use PHPUnit\Framework\TestCase;

final class AnyOfTest extends TestCase
{
    public function testIsSatisfiedWhenAnyAlternativeIs(): void
    {
        $spec = (new RequiredMetadataFields(['approvedBy']))->or(new MetadataFieldEquals('status', 'draft'));

        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['approvedBy' => 'Jane'])));
        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'draft'])));
        self::assertSame([], $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'draft'])));
    }

    public function testAFailureIsOneReasonThatOffersEveryAlternative(): void
    {
        // One numbered message instead of separate errors, since fixing any one alternative is enough.
        $spec = (new RequiredMetadataFields(['approvedBy']))->or(new MetadataFieldEquals('status', 'draft'));

        self::assertSame(
            ['None of the alternatives is met; fix one of them: (1) Missing required metadata field(s): approvedBy.'
                . ' (2) Metadata field "status" must be "draft".'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'final'])),
        );
    }

    public function testAnAlternativeWithSeveralReasonsKeepsThemTogether(): void
    {
        $strict = (new MaxDocumentSize(2))->and(new RequiredMetadataFields(['author']));
        $spec = $strict->or(new MetadataFieldEquals('status', 'draft'));

        self::assertSame(
            ['None of the alternatives is met; fix one of them: (1) Document size of 3 bytes exceeds the maximum'
                . ' of 2 bytes. Missing required metadata field(s): author. (2) Metadata field "status" must be "draft".'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'abc')),
        );
    }

    public function testChainedOrsAreNumberedAsOneList(): void
    {
        $spec = (new MetadataFieldEquals('status', 'draft'))
            ->or(new MetadataFieldEquals('status', 'final'))
            ->or(new MetadataFieldEquals('status', 'archived'));

        self::assertSame(
            ['None of the alternatives is met; fix one of them: (1) Metadata field "status" must be "draft".'
                . ' (2) Metadata field "status" must be "final". (3) Metadata field "status" must be "archived".'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x')),
        );
        self::assertSame(
            '(metadata field "status" is "draft" or metadata field "status" is "final"'
                . ' or metadata field "status" is "archived")',
            $spec->describe(),
        );
    }
}
