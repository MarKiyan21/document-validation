<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Specification;

use DocumentValidation\Document;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\RequiredMetadataFields;
use DocumentValidation\Specification\Conditional;
use PHPUnit\Framework\TestCase;

final class ConditionalTest extends TestCase
{
    private MetadataFieldEquals $isInvoice;
    private RequiredMetadataFields $invoiceFields;
    private RequiredMetadataFields $otherFields;

    protected function setUp(): void
    {
        $this->isInvoice = new MetadataFieldEquals('documentType', 'invoice');
        $this->invoiceFields = new RequiredMetadataFields(['invoiceNumber', 'amount']);
        $this->otherFields = new RequiredMetadataFields(['author']);
    }

    public function testAppliesTheThenBranchWhenTheConditionHolds(): void
    {
        $policy = new Conditional(when: $this->isInvoice, then: $this->invoiceFields, otherwise: $this->otherFields);

        self::assertSame(
            ['Missing required metadata field(s): invoiceNumber, amount.'],
            $policy->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['documentType' => 'invoice'])),
        );
    }

    public function testAppliesTheOtherwiseBranchWhenItDoesNot(): void
    {
        $policy = new Conditional(when: $this->isInvoice, then: $this->invoiceFields, otherwise: $this->otherFields);

        self::assertSame(
            ['Missing required metadata field(s): author.'],
            $policy->whyNotSatisfiedBy(new Document('d', 'tenant-1', 'x', ['documentType' => 'memo'])),
        );
    }

    public function testWithoutOtherwiseOtherDocumentsPass(): void
    {
        $policy = new Conditional(when: $this->isInvoice, then: $this->invoiceFields);

        self::assertTrue($policy->isSatisfiedBy(new Document('d', 'tenant-1', 'x')));
        self::assertSame(
            '(if metadata field "documentType" is "invoice" then metadata field(s) invoiceNumber, amount are filled in'
                . ' otherwise any document)',
            $policy->describe(),
        );
    }

    public function testGivesTheSameVerdictAsTheBooleanFormButOnlyTheRelevantReasons(): void
    {
        // The boolean form gives the same verdict, but its error also contains the useless
        // "must not be an invoice" part. Conditional only reports the branch that applies.
        $conditional = new Conditional(when: $this->isInvoice, then: $this->invoiceFields, otherwise: $this->otherFields);
        $boolean = $this->isInvoice->and($this->invoiceFields)
            ->or($this->isInvoice->not()->and($this->otherFields));
        $invoice = new Document('d', 'tenant-1', 'x', ['documentType' => 'invoice', 'author' => 'Jane']);

        self::assertFalse($conditional->isSatisfiedBy($invoice));
        self::assertFalse($boolean->isSatisfiedBy($invoice));
        self::assertSame(
            ['Missing required metadata field(s): invoiceNumber, amount.'],
            $conditional->whyNotSatisfiedBy($invoice),
        );
        self::assertSame(
            ['None of the alternatives is met; fix one of them: (1) Missing required metadata field(s):'
                . ' invoiceNumber, amount. (2) Document must not match: metadata field "documentType" is "invoice".'],
            $boolean->whyNotSatisfiedBy($invoice),
        );
    }
}
