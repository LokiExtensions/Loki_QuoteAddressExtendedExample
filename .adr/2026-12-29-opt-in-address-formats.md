# Keep example address formats opt-in

- Date: 2026-12-29
- Status: Accepted

## Context

The example adds `example_address_field` to the extended quote and customer address tables. `Loki_QuoteAddressExtended` 1.0.1 supplies order-address linking and the address-renderer variable. Merchants may already maintain custom address templates, so automatically replacing or appending configuration would change existing storefront and sales document output.

## Decision

Document explicit opt-in snippets in `docs/address-formats.md` for `customer/address_templates/html` and `customer/address_templates/pdf`, preserving the merchant's current template. Use the parent's `{{var example_address_field}}` and `{{depend example_address_field}}` support instead of adding another renderer or duplicating persistence logic.

Exercise the real example column in `Test/Integration/AddressFormatTest.php`, including order-address linking, conditional empty output, escaped HTML, PDF address formatting and non-opted-in merchant formats. Exercise the merged example component and physical/virtual address selection in `Test/Integration/ComponentTest.php`.

## Consequences

- Backward compatibility: existing merchant address formats are unchanged.
- No method signatures, DI configuration, schema or production templates change for this decision.
- Customer order details and print output gain the field only after opting in to the HTML address format.
- Standard sales PDF addresses gain the field only after opting in to the PDF address format.
- Themes and PDF extensions that bypass the standard address renderer require their own integration.
- Integration coverage checks renderer output; browser print layout and complete PDF document appearance remain separate acceptance checks.

## Upgrade notes

Preserve existing address templates and append only the documented optional fragment at the desired scope. Remove the fragment to opt out. Customer address-book editing is separate from order address formatting.
