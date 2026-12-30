%title: Opt in to example address notes in sales emails
%status: complete
---

**As a** merchant,
**I want to** explicitly select example sales emails,
**So that** installing the example does not replace my existing email customization.

## Acceptance Criteria

### when-installing-or-upgrading

**Given** existing core, theme or merchant email selections,
**When** I install or upgrade this example,
**Then** core template registrations and saved selections remain unchanged.

### when-selecting-an-example-template

**Given** order, invoice, shipment and credit memo email settings,
**When** I choose their customer or guest example templates,
**Then** all eight unique templates are available and render the address note.

### when-the-note-is-empty

**Given** any of the eight selected example templates,
**When** the relevant address note is empty,
**Then** no empty note label is rendered.

### when-the-note-contains-markup

**Given** any of the eight selected example templates,
**When** its note contains markup-like text,
**Then** the note is escaped rather than interpreted as markup.

## Automated coverage

| Scenario | Test |
| --- | --- |
| `when-installing-or-upgrading` | `EmailRegistrationTest::testRegistrationsAreUniqueOptInTemplates`, `testMagentoTemplateIdsStillResolveToMagentoSales` |
| `when-selecting-an-example-template` | `EmailRenderingTest::testBothAddressesRenderTheirOwnValues`, `testShippingOnlyOmitsTheBillingRow`, `testBillingOnlyOmitsTheShippingRow` |
| `when-the-note-is-empty` | `EmailRenderingTest::testEmptyValuesOmitBothExampleRows` |
| `when-the-note-contains-markup` | `EmailRenderingTest::testAddressValuesAreEscapedAsText` |

The email integration suite renders the actual registered customer and guest files
with empty, populated and markup-like values. See
`docs/email-templates.md` for selection and migration instructions.
