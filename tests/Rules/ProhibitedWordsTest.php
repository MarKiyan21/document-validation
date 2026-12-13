<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rules;

use DocumentValidation\Document;
use DocumentValidation\Rules\ProhibitedWords;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProhibitedWordsTest extends TestCase
{
    public function testIsSatisfiedByCleanContent(): void
    {
        self::assertTrue((new ProhibitedWords(['confidential']))->isSatisfiedBy(new Document('d', 'tenant-1', 'A report.')));
    }

    public function testFindsWordsIgnoringCaseAndListsEachOnce(): void
    {
        $spec = new ProhibitedWords(['secret', 'confidential', 'draft']);
        $content = 'CONFIDENTIAL: the Secret plan. Keep it secret.';

        self::assertSame(
            ['Content contains prohibited word(s): secret, confidential.'],
            $spec->whyNotSatisfiedBy(new Document('d', 'tenant-1', $content)),
        );
    }

    public function testMatchesWholeWordsOnly(): void
    {
        self::assertTrue((new ProhibitedWords(['ass']))->isSatisfiedBy(new Document('d', 'tenant-1', 'A classic assessment.')));
    }

    public function testMatchesWordsInAnyAlphabet(): void
    {
        $spec = new ProhibitedWords(['tajne', 'таємно']);

        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'To jest TAJNE.')));
        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'Це ТАЄМНО.')));
        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'Nietajne pismo.')));
    }

    public function testTreatsRegexCharactersLiterally(): void
    {
        $spec = new ProhibitedWords(['c++']);

        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'We need C++ developers.')));
        self::assertTrue($spec->isSatisfiedBy(new Document('d', 'tenant-1', 'We need C developers.')));
    }

    public function testStillFindsWordsInContentWithBrokenUtf8(): void
    {
        // preg_match() with /u fails on invalid UTF-8, make sure the document doesn't slip through because of it.
        $spec = new ProhibitedWords(['secret']);

        self::assertFalse($spec->isSatisfiedBy(new Document('d', 'tenant-1', "secret \xFF\xFE data")));
    }

    public function testDescribesWhatItRequires(): void
    {
        self::assertSame(
            'content has none of the words: secret, draft',
            (new ProhibitedWords(['Secret', 'draft', 'SECRET']))->describe(),
        );
    }

    public function testRefusesAnEmptyWordList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWords([]);
    }

    public function testRefusesABlankWord(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWords(['ok', '']);
    }

    public function testRefusesAWordThatIsNotValidUtf8(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWords(["bad\xFF"]);
    }
}
