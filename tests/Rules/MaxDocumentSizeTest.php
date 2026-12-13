<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Document;
use DocumentValidation\Rules\MaxDocumentSize;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MaxDocumentSizeTest extends TestCase
{
    public function testIsSatisfiedAtTheLimit(): void
    {
        $spec = new MaxDocumentSize(5);

        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', '12345')));
        self::assertSame([], $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', '12345')));
    }

    public function testExplainsAFailureOneByteOverTheLimit(): void
    {
        $spec = new MaxDocumentSize(5);
        $document = new Document('d', 'tenant-1', '123456');

        self::assertFalse($spec->isSatisfiedBy($document));
        self::assertSame(
            ['Document size of 6 bytes exceeds the maximum of 5 bytes.'],
            $spec->whyNotSatisfiedBy($document),
        );
    }

    public function testCountsMultibyteCharactersAsBytes(): void
    {
        // 5 chars but 6 bytes, and the limit is in bytes.
        self::assertFalse((new MaxDocumentSize(5))->isSatisfiedBy(new Document('d', 'tenant-1', 'żabka')));
    }

    public function testAnEmptyDocumentFitsAnyLimit(): void
    {
        self::assertTrue((new MaxDocumentSize(1))->isSatisfiedBy(new Document('d', 'tenant-1', '')));
    }

    public function testDescribesWhatItRequires(): void
    {
        self::assertSame('content is at most 5 bytes', (new MaxDocumentSize(5))->describe());
    }

    public function testRefusesANonPositiveLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MaxDocumentSize(0);
    }
}
