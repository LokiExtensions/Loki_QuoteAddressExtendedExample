# Opt-in order address formats

The example stores `example_address_field` through `Loki_QuoteAddressExtended` (1.0.1 or later). The parent makes this column available as `{{var example_address_field}}` when Magento renders an order address. It links the saved quote-address row to the order address during order placement.

Installing this example **does not change merchant address-format configuration**. Existing custom formats stay in place. The example's separate checkout, admin and email output does not require the following opt-in.

## Enable the field in customer order details and print views

In **Stores → Configuration → Customers → Customer Configuration → Address Templates**, select the intended configuration scope. Preserve the existing **HTML** template (`customer/address_templates/html`) and append:

```html
{{depend example_address_field}}<br />Example address field: {{var example_address_field}}{{/depend}}
```

Save configuration and clean the configuration cache. Magento's standard customer order details and print views use this HTML address renderer. A theme or extension that supplies its own address output must explicitly use the renderer or render the field itself.

The parent escapes the field value in HTML. Do not add a `raw` filter or render unescaped customer input. The conditional avoids an orphaned label for an empty field or an address without an extended row.

## Enable the field in sales PDF addresses

Preserve the existing **PDF** template (`customer/address_templates/pdf`) and insert the following before its final line separator:

```text
{{depend example_address_field}}|Example address field: {{var example_address_field}}{{/depend}}
```

Magento's PDF address format uses `|` as its line separator. Preserve the existing template's separators and avoid introducing duplicate ones. This affects standard sales PDF address rendering, not PDF implementations that bypass Magento's address renderer.

For a plain-text consumer using `customer/address_templates/text`, the corresponding optional line is:

```text
{{depend example_address_field}}
Example address field: {{var example_address_field}}{{/depend}}
```

Only configure formats used by your store. Back up the current values first; remove these additions to opt out. Do not replace the complete merchant template with these snippets.

## Address selection and boundaries

- Physical carts use the shipping address; virtual carts use the billing address.
- Each address renders its own linked value. A shipping value is not automatically repeated on billing output.
- These snippets target **order addresses**, including customer order history and print views, not customer address-book formatting. Address-book persistence and editing are separate parent-module features.
- Existing orders without a linked value render without the optional label.
- No setup patch, configuration default, or automatic database write enables these formats.

`Test/Integration/AddressFormatTest.php` temporarily configures HTML/PDF templates, places orders using the real example column, and checks parent order-address linking, escaping, empty values and unchanged non-opted-in templates. It tests the shared address renderer, not browser print dialogs or generated PDF bytes. Verify the final appearance in your active theme and PDF implementation before enabling it for customers.
