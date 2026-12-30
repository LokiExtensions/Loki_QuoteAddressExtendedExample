# Require the established extended-address contract

- Date: 2026-12-29
- Status: Accepted

## Context

The example uses the parent module's customer address synchronization, admin editing,
email variables and configurable address rendering. Its dependency previously allowed
any 1.0 release even though the reviewed baseline for these behaviors is 1.0.1.

## Decision

Require `loki-checkout/magento2-quote-address-extended` at `^1.0.1` in
`composer.json`. Keep storage and synchronization in that package rather than
reimplementing them in the example. Document `setup:upgrade` after enabling the
modules so the example columns are installed.

## Consequences

- Installations with parent version 1.0.0 must update the parent.
- No additional storage or automatic merchant configuration changes are introduced.
- The example's acceptance tests exercise the concrete field using parent services.
