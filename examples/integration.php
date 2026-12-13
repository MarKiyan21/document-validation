<?php

declare(strict_types=1);

/*
 * Integration example: builds a few rules, combines them into per-tenant policies and validates sample
 * documents. Covers a valid document, one with several errors, a failed or(), a failed not() and an
 * unknown tenant.
 *
 * Usage: php examples/integration.php
 */

require __DIR__ . '/../vendor/autoload.php';

use DocumentValidation\Document;
use DocumentValidation\DocumentValidator;
use DocumentValidation\Rules\MaxDocumentSize;
use DocumentValidation\Rules\MetadataFieldEquals;
use DocumentValidation\Rules\ProhibitedWords;
use DocumentValidation\Rules\RequiredMetadataFields;
use DocumentValidation\Specification\AnyDocument;
use DocumentValidation\Specification\Conditional;
use DocumentValidation\Tenant\InMemoryTenantPolicies;
use DocumentValidation\Tenant\UnknownTenant;
use DocumentValidation\ValidationResult;

// 1. Basic rules.
$smallFiles = new MaxDocumentSize(200);
$noSecrets = new ProhibitedWords(['confidential', 'secret']);
$isInvoice = new MetadataFieldEquals('documentType', 'invoice');
$isDraft = new MetadataFieldEquals('status', 'draft');
$isArchived = new MetadataFieldEquals('status', 'archived');

// 2. Per-tenant policies built from those rules.
// tenant-1: small files, no secrets; invoices need a number and an amount, anything else needs an author.
$tenant1Policy = $smallFiles
    ->and($noSecrets)
    ->and(new Conditional(
        when: $isInvoice,
        then: new RequiredMetadataFields(['invoiceNumber', 'amount']),
        otherwise: new RequiredMetadataFields(['author']),
    ));
// tenant-2: either approved or still a draft, and never archived.
$tenant2Policy = (new RequiredMetadataFields(['approvedBy']))->or($isDraft)->and($isArchived->not());

$policies = (new InMemoryTenantPolicies())
    ->withPolicy('tenant-1', $tenant1Policy)
    ->withPolicy('tenant-2', $tenant2Policy)
    ->withPolicy('tenant-3', new AnyDocument()); // intentionally accepts everything

echo "Policies:\n";
foreach (['tenant-1' => $tenant1Policy, 'tenant-2' => $tenant2Policy] as $tenantId => $policy) {
    printf("  %s: %s\n", $tenantId, $policy->describe());
}
echo "\n";

// 3. One validator for all tenants, the policy is picked by the document's tenant id.
$validator = new DocumentValidator($policies);

$documents = [
    new Document('doc-1', 'tenant-1', 'Invoice for March.', [
        'documentType' => 'invoice',
        'invoiceNumber' => 'INV-0042',
        'amount' => 1200,
    ]),
    new Document('doc-2', 'tenant-1', 'CONFIDENTIAL: merger terms. ' . str_repeat('x', 200), [
        'documentType' => 'invoice',
        'amount' => 0,
    ]),
    new Document('doc-3', 'tenant-1', 'Meeting notes.', ['author' => 'Jane Doe']),
    new Document('doc-4', 'tenant-2', 'Quarterly plan.', ['status' => 'final']),
    new Document('doc-5', 'tenant-2', 'Old plan.', ['status' => 'archived', 'approvedBy' => 'John Roe']),
    new Document('doc-6', 'tenant-3', 'Anything at all, even a secret.'),
    new Document('doc-7', 'tenant-4', 'A tenant nobody configured.'),
];

// 4. Validate. An unknown tenant is a config error, so it's handled separately from validation errors.
foreach ($documents as $document) {
    try {
        report($document, $validator->validate($document));
    } catch (UnknownTenant $error) {
        printf("%s (%s): not validated: %s\n", $document->id, $document->tenantId, $error->getMessage());
    }
}

function report(Document $document, ValidationResult $result): void
{
    if ($result->isValid) {
        printf("%s (%s): valid\n", $document->id, $document->tenantId);

        return;
    }
    printf("%s (%s): invalid\n", $document->id, $document->tenantId);
    foreach ($result->errors as $message) {
        printf("  - %s\n", $message);
    }
}
