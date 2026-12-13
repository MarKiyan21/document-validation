<?php

declare(strict_types=1);

namespace DocumentValidation\Rules;

use DocumentValidation\Document;
use DocumentValidation\Specification\AbstractSpecification;
use InvalidArgumentException;
use RuntimeException;

/**
 * Rejects content that contains any of the given words.
 *
 * - case-insensitive, whole words only ("ass" won't match "classic")
 * - works with any alphabet, not just Latin
 * - regex special chars are escaped, so "c++" is matched literally
 * - each word found is reported once
 */
final class ProhibitedWords extends AbstractSpecification
{
    /** @var list<string> */
    private readonly array $words;

    /**
     * @param list<string> $words
     */
    public function __construct(array $words)
    {
        if ($words === []) {
            throw new InvalidArgumentException('At least one prohibited word must be given.');
        }
        foreach ($words as $word) {
            if (!mb_check_encoding($word, 'UTF-8')) {
                throw new InvalidArgumentException('Prohibited words must be valid UTF-8.');
            }
            if (trim($word) === '') {
                throw new InvalidArgumentException('Prohibited words must not be blank.');
            }
        }
        $this->words = array_values(array_unique(array_map(
            static fn (string $word): string => mb_strtolower(trim($word), 'UTF-8'),
            $words,
        )));
    }

    public function whyNotSatisfiedBy(Document $document): array
    {
        // preg_match() with /u fails on invalid UTF-8 and we'd treat that as "nothing found".
        // Scrub the bad bytes first so the rest of the text still gets checked.
        $content = mb_scrub($document->content, 'UTF-8');
        $found = array_values(array_filter(
            $this->words,
            static fn (string $word): bool => self::contains($content, $word),
        ));
        if ($found === []) {
            return [];
        }

        return [sprintf('Content contains prohibited word(s): %s.', implode(', ', $found))];
    }

    public function describe(): string
    {
        return sprintf('content has none of the words: %s', implode(', ', $this->words));
    }

    private static function contains(string $content, string $word): bool
    {
        // Lookarounds instead of \b, otherwise words ending in non-word chars ("c++") would never match.
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu';
        $matched = preg_match($pattern, $content);
        if ($matched === false) {
            throw new RuntimeException(sprintf('Could not search the content for "%s".', $word));
        }

        return $matched === 1;
    }
}
