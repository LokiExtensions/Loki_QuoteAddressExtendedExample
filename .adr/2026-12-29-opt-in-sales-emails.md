# Make example sales emails opt-in

- Date: 2026-12-29
- Status: Accepted

## Context

Version 0.0.1 registered eight example templates under Magento's existing sales
email IDs. Enabling an example module consequently changed default customer and
guest emails without merchant selection.

## Decision

Register the eight templates in `etc/email_templates.xml` with the unique prefix
`loki_quote_address_extended_example_` before their former IDs and distinct
`Loki Example` labels. Keep the existing `view/frontend/email/*.html` files and
reuse the email variables provided by `Loki_QuoteAddressExtended` 1.0.1.
Do not migrate configuration, replace stored selections, or modify theme files.

## Consequences

- Backward compatibility: stores relying on the former implicit override must
  explicitly select the new templates to keep the example field in these emails.
  Original Magento IDs resolve to Magento's templates and existing theme fallback.
- Existing custom and store-scoped configuration values remain untouched.
- Template filenames and their conditional, escaped address-field output remain
  unchanged. Theme overrides are selected according to their owning module.
- No PHP production classes, storage, schema, DI or email observers are added.
- Integration coverage checks opt-in registrations, original ID ownership and
  rendering all eight templates with empty, populated and HTML-like values.

## Upgrade notes

Follow `docs/email-templates.md` to review scope inheritance and explicitly select
customer/guest order, invoice, shipment and credit memo templates. Saved custom
templates can retain their design and incorporate the escaped variables instead.
Review theme-specific selections rather than automatically remapping them.
