<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use DocumentValidation\ValidationResult;
use PHPUnit\Framework\TestCase;

final class ValidationResultTest extends TestCase
{
    public function testAValidResultHasNoErrors(): void
    {
        $result = ValidationResult::valid();

        self::assertTrue($result->isValid);
        self::assertSame([], $result->errors);
    }

    public function testIsInvalidExactlyWhenThereAreErrors(): void
    {
        self::assertTrue(ValidationResult::fromErrors([])->isValid);

        $result = ValidationResult::fromErrors(['first', 'second']);

        self::assertFalse($result->isValid);
        self::assertSame(['first', 'second'], $result->errors);
    }

    public function testErrorsBecomeAList(): void
    {
        self::assertSame(['a', 'b'], ValidationResult::fromErrors([3 => 'a', 7 => 'b'])->errors);
    }
}
