<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Specification;

use DocumentValidation\Document;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\ProhibitedWords;
use DocumentValidation\Rules\RequiredMetadataFields;
use DocumentValidation\Specification\AllOf;
use PHPUnit\Framework\TestCase;

final class AllOfTest extends TestCase
{
    public function testAndCollectsTheReasonsOfEveryPartInOrder(): void
    {
        $spec = (new MaxDocumentSize(3))
            ->and(new RequiredMetadataFields(['author']))
            ->and(new ProhibitedWords(['secret']));

        self::assertSame([
            'Document size of 6 bytes exceeds the maximum of 3 bytes.',
            'Missing required metadata field(s): author.',
            'Content contains prohibited word(s): secret.',
        ], $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'secret')));
    }

    public function testIsSatisfiedOnlyWhenEveryPartIs(): void
    {
        $spec = (new MaxDocumentSize(10))->and(new ProhibitedWords(['secret']));

        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'fine')));
        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'secret')));
    }

    public function testChainedAndsStayFlat(): void
    {
        $spec = (new MaxDocumentSize(1))->and(new MaxDocumentSize(2))->and(new MaxDocumentSize(3));

        self::assertInstanceOf(AllOf::class, $spec);
        self::assertSame(
            '(content is at most 1 bytes and content is at most 2 bytes and content is at most 3 bytes)',
            $spec->describe(),
        );
    }
}
