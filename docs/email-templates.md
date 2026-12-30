# Opt-in sales email templates

Installing this example does not select or replace a sales email template. Magento's
original template IDs remain owned by `Magento_Sales`. Existing database templates,
store-view selections and theme files are not changed.

The parent `Loki_QuoteAddressExtended` module (1.0.1 or later) supplies
`loki_shipping_address_extended` and `loki_billing_address_extended` to sales emails.
These example templates display each object's `example_address_field` only when
populated and escape its value as HTML text. No additional storage or email-variable
observer is installed by this example.

## Select templates explicitly

Open **Stores > Settings > Configuration > Sales > Sales Emails**. Select the
intended scope, and disable inheritance only for settings you deliberately want to
change. Select the matching **Loki Example** template in each desired field:

| Section | Customer field / config path | Guest field / config path |
| --- | --- | --- |
| Order | New Order Confirmation Template — `sales_email/order/template` | New Order Confirmation Template for Guest — `sales_email/order/guest_template` |
| Invoice | Invoice Email Template — `sales_email/invoice/template` | Invoice Email Template for Guest — `sales_email/invoice/guest_template` |
| Shipment | Shipment Email Template — `sales_email/shipment/template` | Shipment Email Template for Guest — `sales_email/shipment/guest_template` |
| Credit Memo | Credit Memo Email Template — `sales_email/creditmemo/template` | Credit Memo Email Template for Guest — `sales_email/creditmemo/guest_template` |

Save only after reviewing the selected scope and inheritance. Preview and send test
emails for both customer and guest orders at each affected store view. Comment/update
emails are not changed.

### Registered IDs

| Dropdown label | Template ID | File |
| --- | --- | --- |
| Loki Example - New Order | `loki_quote_address_extended_example_sales_email_order_template` | `order_new.html` |
| Loki Example - New Order for Guest | `loki_quote_address_extended_example_sales_email_order_guest_template` | `order_new_guest.html` |
| Loki Example - New Invoice | `loki_quote_address_extended_example_sales_email_invoice_template` | `invoice_new.html` |
| Loki Example - New Invoice for Guest | `loki_quote_address_extended_example_sales_email_invoice_guest_template` | `invoice_new_guest.html` |
| Loki Example - New Shipment | `loki_quote_address_extended_example_sales_email_shipment_template` | `shipment_new.html` |
| Loki Example - New Shipment for Guest | `loki_quote_address_extended_example_sales_email_shipment_guest_template` | `shipment_new_guest.html` |
| Loki Example - New Credit Memo | `loki_quote_address_extended_example_sales_email_creditmemo_template` | `creditmemo_new.html` |
| Loki Example - New Credit Memo for Guest | `loki_quote_address_extended_example_sales_email_creditmemo_guest_template` | `creditmemo_new_guest.html` |

All files remain in `view/frontend/email/` under `Loki_QuoteAddressExtendedExample`.
For theme customizations, use
`Loki_QuoteAddressExtendedExample/email/<filename>` within your theme. Overrides
under `Magento_Sales/email/` continue to target the original Magento templates,
not these opt-in templates.

Alternatively, open **Marketing > Communications > Email Templates > Add New
Template**, load a **Loki Example** template, customize and save it, then select that
saved template in Sales Emails. To keep an existing custom email design, add the
desired conditional markup to that existing template instead of replacing it:

```html
{{depend loki_shipping_address_extended.example_address_field}}
<p>{{trans "Example address field"}}: {{var loki_shipping_address_extended.example_address_field|escape}}</p>
{{/depend}}
{{depend loki_billing_address_extended.example_address_field}}
<p>{{trans "Example address field"}}: {{var loki_billing_address_extended.example_address_field|escape}}</p>
{{/depend}}
```

Keep `|escape`; these are user-entered address values.

## Upgrade from 0.0.1

Version 0.0.1 registered these files using Magento's eight `sales_email_*` IDs,
silently overriding default sales emails. Those registrations are now removed.
This is a deliberate behavior change: a store still using an original Magento ID
returns to the Magento/theme template and no longer automatically shows the example
field. No configuration records are migrated or written.

Before upgrading, record the eight selections and their inheritance at every
relevant scope, and review any existing theme overrides or saved email templates.
After upgrading and refreshing Magento's configuration cache:

1. Leave existing custom selections unchanged if they already meet your needs.
2. To retain this example's output, explicitly select the corresponding new ID
   above for each desired customer/guest email and scope.
3. If a previous selection included a theme-specific suffix for an original
   Magento ID, review it and explicitly select the appropriate new template or
   saved custom template. It is not automatically remapped.
4. Existing `Loki_QuoteAddressExtendedExample/email/` theme overrides keep their
   filenames and apply when the new Loki template is selected. Review overrides
   under `Magento_Sales/email/` separately; no theme files are moved or rewritten.
5. Test empty fields, billing-only/shipping-only values and HTML-like text before
   enabling the templates for live mail.

To opt out, explicitly reselect your original Magento or custom templates at the
same scopes. Before disabling or uninstalling this example, replace any selections
that refer to its IDs; otherwise those selections will point to missing templates.
