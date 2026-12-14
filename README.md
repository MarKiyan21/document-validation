# Tenant-configurable document validation

A validation component for a multi-tenant document platform, built on the Specification pattern. Each rule
is a specification, and a tenant's policy is a boolean expression built from them with `and()`, `or()` and
`not()`. For example: "small, no secrets, and invoices need a number while everything else needs an author".

## Run

```sh
composer install
vendor/bin/phpunit             # unit tests
php examples/integration.php   # integration script
```

PHP 8.1+ (tested on 8.5), PHPUnit 10, ext-mbstring. No other dependencies.

## Design

The central idea is that a tenant does not configure a list of rules. It configures one **policy**, which
is a `Specification` built from smaller specifications. Every specification answers three questions that
must agree. `isSatisfiedBy(Document)` says whether the document is acceptable. `whyNotSatisfiedBy(Document)`
gives the messages for the uploader and is empty exactly when the document is acceptable. `describe()` says
in words what the specification requires. `AbstractSpecification` makes `isSatisfiedBy` final and derives
it from the reasons, so the two can never disagree. It also supplies the combinators: `AllOf`, `AnyOf`,
`Not` and `Conditional` (if/then/otherwise). The leaves are `MaxDocumentSize`, `RequiredMetadataFields`,
`ProhibitedWords` and the extra `MetadataFieldEquals`. The extra rule is mainly a condition
(`documentType` is `invoice`, `status` is not `archived`). `TenantPolicies` returns the policy for a tenant
ID, and `DocumentValidator` turns that policy's reasons into a `ValidationResult`. To add a rule, extend
`AbstractSpecification` and implement `whyNotSatisfiedBy()` and `describe()`. The new rule composes with
all the others at once, and nothing in the core changes (a test plugs in an anonymous class).

Most of the design work is in the failure messages. `and` reports the reasons of every failing part, so all
problems are shown at once. `or` must not do the same: separate errors would read as "fix all of these",
while fixing any one alternative is enough. A failed `or` is therefore one message that lists the
alternatives, numbered, each with its own reasons: "None of the alternatives is met; fix one of them: (1)
… (2) …". A failed `not` has no inner reasons, because the inner specification was satisfied. Its reason is
built from the inner `describe()`: "Document must not match: metadata field "status" is "archived"".
`not(not(x))` gives back `x` itself, with `x`'s own reasons. A conditional policy written as
`(invoice and X) or (not invoice and Y)` has the right verdict, but its failure includes "must not be an
invoice", which tells the uploader nothing useful. `Conditional` exists for that reason: the condition only
picks a branch, and only that branch's reasons are reported. A test shows both forms side by side.

Setup errors are kept apart from document errors. A tenant with no policy throws `UnknownTenant` and is
never accepted silently. A tenant that should accept everything is given `AnyDocument` explicitly, so
"accept all" is a deliberate choice that is visible in the configuration. Rules with bad settings (a limit
of 0, an empty word list, a blank field name or a blank expected value) throw when they are created, not
during validation.

## Edge cases covered by the tests

- Size is counted in bytes, not characters (`żabka` is 5 characters and 6 bytes).
- Required metadata: a missing key, `null`, a blank string and an empty array count as missing. `0`, `false`
  and `"0"` are real values. All missing fields are named in one message.
- Prohibited words: matching is case-insensitive and finds whole words only (`ass` does not match
  `classic`). It works in any alphabet (`TAJNE`, `ТАЄМНО`) and takes regex characters literally (`c++`).
  Each word is reported once. Content with broken UTF-8 is still searched and does not pass unchecked, and a
  prohibited word that is not valid UTF-8 is refused.
- Composition: `and` collects every reason in order. `a and b and c` and `a or b or c` stay flat. A failed
  `or` gives one numbered message, and a failed `not` explains itself through `describe()`.
  `not(not(x)) === x`. `Conditional` reports only the chosen branch.
- Laws over a grid of documents: the verdict and the reasons never disagree, and De Morgan's laws hold.
- An unknown tenant throws. `AnyDocument` accepts everything on purpose. A policy set again for the same
  tenant replaces the old one. Blank document, tenant and field ids are refused.

## Why specifications and not a list of rules

The simplest design is one `ValidationRule::validate(): ValidationResult` and a list of rules per tenant,
which always means "all of these". Specifications add `or`, `not` and if/then, which lets a single tenant
hold different requirements for different kinds of documents. The cost is that every rule must also
describe itself, and the failure wording of `or` and `not` needs its own design. A rule returns plain
reasons (`list<string>`), and the result object is only created at the edge, in the validator.
