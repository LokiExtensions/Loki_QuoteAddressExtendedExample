# Customer address book example field

- Date: 2026-12-29
- Status: Accepted

## Context

The optional `example_address_field` already has a column in the parent's customer-address extension table. Customers need to create, edit, clear, and read it in their address book on Luma and Hyvä CSP without introducing EAV attributes or duplicating quote synchronization.

## Decision

Register `Plugin\SaveCustomerAddress` on the customer address repository in frontend DI, restricted to POST requests for the standard customer address form action. Validate string type, UTF-8 encoding, and the 255-character limit before the address save. Preserve Magento's controller, CSRF validation, and ownership checks, and additionally verify ownership through the parent's `CustomerAddressOwnership`.

Persist only the example column using `CustomerAddressExtendedRepository` after Magento assigns the address ID. Omitted input leaves existing data unchanged; an empty string clears the value. The parent continues to own all customer-to-quote and quote-to-customer synchronization.

Render a native form-associated input before the standard address form using `customer_address_form.xml`. Both supported themes use the `form-validate` form ID. A separate address-book section lists escaped values beside links identifying each address. These templates need no JavaScript and do not replace theme templates.

## Consequences

The overview reuses the native `address_grid` current-page selection and at most two default addresses from `address_book`, deduplicated by ID. The grid customer and every selected address must match the session customer. One filtered parent collection query loads only the selected extension values; missing extension rows remain empty. Single-address form reads retain the parent's ownership check. No new parent API or storage abstraction is needed.

- No new tables, EAV attributes, endpoints, preferences, or changes to parent contracts.
- The field is optional. Invalid input produces Magento's normal input error and retains the attempted text in session for correction.
- Both presentation blocks are private, non-cacheable account-page blocks and enforce customer ownership before reading values.
- Theme overrides changing the address form ID must also update the input's `form` attribute.
- Address persistence and extension persistence are separate repository operations. If extension persistence fails, Magento reports failure, but the base address might already have been saved.
- The field is displayed in a dedicated address-book section rather than altering the core postal address formatter.
