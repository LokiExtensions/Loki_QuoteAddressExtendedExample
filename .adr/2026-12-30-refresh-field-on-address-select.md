# Refresh the example field when a saved address is selected

- Date: 2026-12-30
- Status: Accepted

## Context

When a customer selects another saved address in the checkout, `Loki_QuoteAddressExtended` copies the extended values of that customer address to the quote address. The example field and the sidebar quote details were not refresh targets of the address select components, so they kept showing the value of the previously selected address until the page was reloaded.

## Decision

Add `loki-checkout.customer.example_address_field` and `loki-checkout.sidebar.preview.quote_details` as targets of `loki-checkout.shipping.address.select` and `loki-checkout.billing.address.select` in `etc/loki_components.xml`. Target-only entries merge into the core components. No PHP or template changes are needed.

## Consequences

- The field and the sidebar follow the selected saved address, for physical and virtual carts.
- Each address selection re-renders two additional components.
- Modules that add their own extended-address fields should register the same targets.
