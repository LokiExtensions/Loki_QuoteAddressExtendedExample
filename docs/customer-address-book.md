# Customer address book

The optional **Example address field** is available when adding or editing a customer address. It accepts UTF-8 text up to 255 characters; clearing it stores an empty value. Existing addresses without an extension row display an empty field.

The address-book overview contains an **Example address field** section. Each entry identifies the street and city, links to that address's edit page, and displays its value as escaped text.

The section follows the native `address_grid` current page and also includes billing/shipping defaults from `address_book`, with duplicate defaults shown once. Values are loaded in one parent extension-collection query restricted to those customer-owned address IDs; missing rows display empty text. The section does not enumerate every address or perform per-row ownership/value lookups. Custom themes must retain these native blocks; if either is absent, the section is omitted.

## Integration contract

- Input: `#example_address_field`, name `example_address_field`, `maxlength="255"`.
- Form association: `form="form-validate"`; the existing Magento form retains its action, method, and CSRF token.
- Overview heading: `#example-address-values-title`.
- Overview value: `[data-example-address-id="<customer-address-id>"]`.
- No JavaScript, Alpine expressions, or CSP relaxation.
- Layout handles: `customer_address_form`, `customer_address_index`.
- Standard POST action: `customer/address/formPost`.
- Omitting the field preserves the existing value; posting an empty string clears it.
- Arrays, malformed UTF-8, and text over 255 characters are rejected server-side.

The frontend repository plugin acts only on this POST action. Core authorization remains intact, with additional checks using the parent's ownership utility before saving extension data. Reads also check ownership. It does not expose a new API.

## Storage and checkout

Requires the parent module's customer-address storage contract (version 1.0.1). Uses the existing `loki_customer_address_extended.example_address_field` column and the parent `CustomerAddressExtendedRepository`. The parent's observers remain responsible for checkout synchronization. No duplicate synchronization or EAV attribute is installed.

## Theme customization

The native form association works with Luma and Hyvä CSP without replacing either theme's address template. If a custom theme changes `form-validate`, update `customer/address/field.phtml` accordingly. The two account-page blocks are non-cacheable.

The base address and extension row are saved by separate repository operations. A storage error is shown as a failed address save; the base address may already exist, so reload the address book before retrying.
