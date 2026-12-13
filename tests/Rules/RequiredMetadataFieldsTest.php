<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Document;
use DocumentValidation\Rules\RequiredMetadataFields;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequiredMetadataFieldsTest extends TestCase
{
    public function testIsSatisfiedWhenEveryFieldHasAValue(): void
    {
        $spec = new RequiredMetadataFields(['author', 'category']);
        $document = new Document('d', 'tenant-1', 'x', ['author' => 'Jane', 'category' => 'invoice', 'extra' => 1]);

        self::assertTrue($spec->isSatisfiedBy($document));
    }

    public function testNamesEveryMissingFieldInOneReason(): void
    {
        $spec = new RequiredMetadataFields(['author', 'category', 'language']);

        self::assertSame(
            ['Missing required metadata field(s): author, language.'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['category' => 'invoice'])),
        );
    }

    /** @return iterable<string, array{mixed}> */
    public static function emptyValues(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'empty array' => [[]];
    }

    #[DataProvider('emptyValues')]
    public function testAnEmptyValueCountsAsMissing(mixed $value): void
    {
        $spec = new RequiredMetadataFields(['author']);

        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['author' => $value])));
    }

    /** @return iterable<string, array{mixed}> */
    public static function presentValues(): iterable
    {
        yield 'zero' => [0];
        yield 'false' => [false];
        yield 'string zero' => ['0'];
    }

    #[DataProvider('presentValues')]
    public function testAFalsyButRealValueCountsAsPresent(mixed $value): void
    {
        $spec = new RequiredMetadataFields(['pages']);

        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['pages' => $value])));
    }

    public function testFieldNamesAreDeduplicated(): void
    {
        $spec = new RequiredMetadataFields(['author', 'author']);

        self::assertSame(
            ['Missing required metadata field(s): author.'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x')),
        );
        self::assertSame('metadata field(s) author are filled in', $spec->describe());
    }

    public function testRefusesAnEmptyFieldList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFields([]);
    }

    public function testRefusesABlankFieldName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFields(['author', ' ']);
    }
}
