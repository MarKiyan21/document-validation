<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use DocumentValidation\Document;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase
{
    public function testExposesItsData(): void
    {
        $document = new Document('doc-1', 'tenant-1', 'Hello', ['author' => 'Jane']);

        self::assertSame('doc-1', $document->id);
        self::assertSame('tenant-1', $document->tenantId);
        self::assertSame('Hello', $document->content);
        self::assertSame(['author' => 'Jane'], $document->metadata);
    }

    public function testSizeIsCountedInBytesNotCharacters(): void
    {
        // "ż" takes 2 bytes in UTF-8, so 5 chars = 6 bytes.
        self::assertSame(6, (new Document('doc-1', 'tenant-1', 'żabka'))->sizeInBytes());
    }

    /** @return iterable<string, array{string, string}> */
    public static function blankIdentifiers(): iterable
    {
        yield 'empty id' => ['', 'tenant-1'];
        yield 'blank id' => ['   ', 'tenant-1'];
        yield 'empty tenant' => ['doc-1', ''];
        yield 'blank tenant' => ['doc-1', ' '];
    }

    #[DataProvider('blankIdentifiers')]
    public function testRefusesBlankIdentifiers(string $id, string $tenantId): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Document($id, $tenantId, 'content');
    }
}
