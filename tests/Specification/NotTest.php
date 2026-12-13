<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Specification;

use DocumentValidation\Document;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\ProhibitedWords;
use PHPUnit\Framework\TestCase;

final class NotTest extends TestCase
{
    public function testIsSatisfiedExactlyWhenTheInnerSpecificationIsNot(): void
    {
        $notArchived = (new MetadataFieldEquals('status', 'archived'))->not();

        self::assertTrue($notArchived->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'draft'])));
        self::assertFalse($notArchived->isSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'archived'])));
    }

    public function testExplainsAFailureWithWhatTheInnerSpecificationRequires(): void
    {
        // The inner spec passed and has no reasons of its own, so its description is used instead.
        $notArchived = (new MetadataFieldEquals('status', 'archived'))->not();

        self::assertSame(
            ['Document must not match: metadata field "status" is "archived".'],
            $notArchived->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['status' => 'archived'])),
        );
        self::assertSame('not (metadata field "status" is "archived")', $notArchived->describe());
    }

    public function testNotOfNotIsTheOriginal(): void
    {
        $spec = new ProhibitedWords(['secret']);

        self::assertSame($spec, $spec->not()->not());
    }
}
