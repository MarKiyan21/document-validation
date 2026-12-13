<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Document;
use DocumentValidation\Rules\MetadataFieldEquals;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MetadataFieldEqualsTest extends TestCase
{
    public function testIsSatisfiedByTheExactValue(): void
    {
        $spec = new MetadataFieldEquals('documentType', 'invoice');

        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['documentType' => 'invoice'])));
    }

    public function testExplainsAnotherValueOrAMissingField(): void
    {
        $spec = new MetadataFieldEquals('documentType', 'invoice');
        $reason = ['Metadata field "documentType" must be "invoice".'];

        self::assertSame($reason, $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['documentType' => 'memo'])));
        self::assertSame($reason, $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x')));
    }

    public function testComparesStrictly(): void
    {
        $spec = new MetadataFieldEquals('version', '1');

        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['version' => 1])));
        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['version' => 'Invoice'])));
    }

    public function testDescribesWhatItRequires(): void
    {
        self::assertSame(
            'metadata field "documentType" is "invoice"',
            (new MetadataFieldEquals('documentType', 'invoice'))->describe(),
        );
    }

    public function testRefusesABlankFieldName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MetadataFieldEquals(' ', 'invoice');
    }

    public function testRefusesABlankExpectedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MetadataFieldEquals('documentType', '');
    }
}
