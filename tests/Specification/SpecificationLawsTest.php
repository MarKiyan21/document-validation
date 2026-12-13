<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Specification;

use DocumentValidation\Document;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\ProhibitedWords;
use DocumentValidation\Specification\AnyDocument;
use DocumentValidation\Specification\Specification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Invariants that must hold for any combination of specs, checked against a small set of documents.
 */
final class SpecificationLawsTest extends TestCase
{
    /** @return iterable<string, array{Document}> */
    public static function documents(): iterable
    {
        yield 'short draft' => [new Document('d', 'tenant-1', 'ok', ['status' => 'draft'])];
        yield 'long draft' => [new Document('d', 'tenant-1', 'far too long', ['status' => 'draft'])];
        yield 'short secret' => [new Document('d', 'tenant-1', 'secret', ['status' => 'final'])];
        yield 'long secret' => [new Document('d', 'tenant-1', 'a long secret', [])];
    }

    /** @return array<string, Specification> */
    private static function specifications(): array
    {
        $short = new MaxDocumentSize(6);
        $clean = new ProhibitedWords(['secret']);
        $draft = new MetadataFieldEquals('status', 'draft');

        return [
            'short' => $short,
            'not clean' => $clean->not(),
            'short and clean' => $short->and($clean),
            'short or draft' => $short->or($draft),
            'not (clean or draft)' => $clean->or($draft)->not(),
            'nested' => $short->or($clean->and($draft->not())),
            'anything' => new AnyDocument(),
        ];
    }

    #[DataProvider('documents')]
    public function testAVerdictAndItsReasonsNeverDisagree(Document $document): void
    {
        foreach (self::specifications() as $name => $spec) {
            self::assertSame(
                $spec->isSatisfiedBy($document),
                $spec->whyNotSatisfiedBy($document) === [],
                $name,
            );
        }
    }

    #[DataProvider('documents')]
    public function testDeMorganHolds(Document $document): void
    {
        $short = new MaxDocumentSize(6);
        $draft = new MetadataFieldEquals('status', 'draft');

        self::assertSame(
            $short->or($draft)->not()->isSatisfiedBy($document),
            $short->not()->and($draft->not())->isSatisfiedBy($document),
        );
        self::assertSame(
            $short->and($draft)->not()->isSatisfiedBy($document),
            $short->not()->or($draft->not())->isSatisfiedBy($document),
        );
    }
}
