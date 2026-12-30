%title: Read and edit order address notes
%status: complete
---

**As a** merchant,
**I want to** retain address notes on order documents,
**So that** customer instructions remain available after checkout.

## Acceptance Criteria

### when-viewing-sales-documents

**Given** an order containing an example address note,
**When** I view its admin order, invoice, shipment or credit memo,
**Then** the correct address note is shown.

### when-editing-an-order-address

**Given** an existing order,
**When** an authorized administrator changes its example address field,
**Then** the updated note persists without disabling form-key protection.

### when-opting-in-to-address-formats

**Given** merchant-owned address formats,
**When** the merchant adds the documented example variable and conditional,
**Then** customer order, print and PDF address output includes populated notes
**And** empty notes do not leave an empty label.

### when-preserving-merchant-formats

**Given** existing address formats,
**When** the module is installed,
**Then** those formats are not overwritten automatically.

### when-rendering-html-addresses

**Given** a note containing markup-like text,
**When** the configured HTML address format renders it,
**Then** the text is escaped.

## Automated coverage

| Scenario | Integration test |
| --- | --- |
| `when-viewing-sales-documents`, `when-editing-an-order-address` | Browser: `admin-order-view-test.spec.ts` (Luma and Hyvä CSP, physical and virtual): edit the order address with form-key protection enabled, then view the order, invoice, shipment (physical) and credit memo |
| `when-opting-in-to-address-formats` | `AddressFormatTest::testOptInHtmlOrderAndPrintFormatUsesLinkedExampleColumn`, `testOptInPdfAddressFormatUsesLinkedExampleColumn`, `testOptInFormatsOmitLabelWhenExampleIsEmpty` |
| `when-preserving-merchant-formats` | `AddressFormatTest::testMerchantFormatsWithoutOptInRemainUnchanged` |
| `when-rendering-html-addresses` | `AddressFormatTest::testOptInHtmlOrderAndPrintFormatUsesLinkedExampleColumn` |

Admin workflows are in `Test/Playwright/admin-order-view-test.spec.ts`.
Address-format integration tests exercise the example column using the parent's
rendering extension. They check the shared print/PDF address-renderer output, not
generated PDF bytes. See `docs/address-formats.md` for opt-in instructions.
