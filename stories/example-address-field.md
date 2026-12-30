%title: Optional extended checkout address field
%status: complete
---

**As a** shopper,
**I want to** retain an optional address note throughout checkout,
**So that** the merchant receives the note with the correct order address.

## Acceptance Criteria

### when-checking-out-a-physical-product

**Given** a cart containing a physical product,
**When** I save the example address field and reload checkout,
**Then** its value and sidebar preview persist on the shipping address.

### when-checking-out-a-virtual-product

**Given** a virtual-only cart,
**When** I save the example address field and place an order,
**Then** its value belongs to the billing address.

### when-leaving-the-field-empty

**Given** an otherwise valid checkout,
**When** I leave or clear the example field,
**Then** checkout remains valid and no empty note is displayed.

### when-switching-saved-addresses

**Given** two saved addresses with different example field values,
**When** I switch the selected checkout address,
**Then** the example field reflects the newly selected address.

## Automated coverage

| Scenario | Integration test |
| --- | --- |
| `when-checking-out-a-physical-product` | `ComponentTest::testPhysicalCartComponentPersistsExampleOnShippingAddress` |
| `when-checking-out-a-virtual-product` | `ComponentTest::testVirtualCartComponentPersistsExampleOnBillingAddress` |
| `when-leaving-the-field-empty` | `ComponentTest::testOptionalExampleCanBeSavedEmptyAndCleared` |
| `when-switching-saved-addresses` | Browser: `customer-address-book-test.spec.ts` "should switch saved addresses without overwriting an existing address-book value on order placement" |

The select components of the shipping and billing address refresh the example field and the
sidebar quote details (`etc/loki_components.xml`), so the field follows the selected address.

Checkout browser scenarios are in `Test/Playwright/example-address-field-test.spec.ts`, for
Luma and Hyvä CSP with physical and virtual carts: rendering, sidebar preview, clearing,
reload persistence, escaping and completing checkout with an empty field.
The integration suite exercises the registered example component and persisted column,
not a replacement component or a mock of the parent's repository.
