%title: Manage the example field in the address book
%status: complete
---

**As a** signed-in customer,
**I want to** create, edit and clear an optional address note,
**So that** I can reuse it without entering it for every order.

## Acceptance Criteria

### when-saving-a-new-address

**Given** the new-address form on Luma or Hyvä CSP,
**When** I save an address with a note of at most 255 characters,
**Then** the note is persisted, displayed and available when editing the address.

### when-clearing-an-existing-note

**Given** an address containing a note,
**When** I clear the note and save,
**Then** reloading the address does not restore its previous value.

### when-exceeding-the-limit

**Given** a valid customer address,
**When** a request submits more than 255 characters or a non-text value,
**Then** server-side validation rejects the value without overwriting the saved note.

### when-accessing-another-customers-address

**Given** an address belonging to another customer,
**When** I attempt to read or update its note,
**Then** access is denied and the stored value is unchanged.

### when-selecting-the-address-at-checkout

**Given** a saved customer address containing a note,
**When** I select it during checkout,
**Then** the parent's address synchronization supplies the saved note.

### when-rendering-special-characters

**Given** a note containing markup-like text,
**When** I view or edit the address,
**Then** it is displayed as text, not executable markup.

## Automated coverage

| Scenario | Integration/unit test |
| --- | --- |
| `when-saving-a-new-address` | `CustomerAddressBookTest::testNewAddressUsesItsAssignedId`, `testCreatesUpdatesAndClearsParentStorage` |
| `when-clearing-an-existing-note` | `CustomerAddressBookTest::testCreatesUpdatesAndClearsParentStorage` |
| `when-exceeding-the-limit` | `CustomerAddressBookTest::testInvalidValueDoesNotChangeStoredAddress`, `CustomerAddressValueTest::testRejectsMoreThan255Characters`, `testRejectsArrayInput` |
| `when-accessing-another-customers-address` | `CustomerAddressBookTest::testCannotSaveAnotherCustomersAddress`, `testForgingCustomerIdDoesNotBypassOwnership`, `testViewModelDoesNotExposeAnotherCustomersValue` |
| `when-selecting-the-address-at-checkout` | Browser: `customer-address-book-test.spec.ts` "should switch saved addresses without overwriting an existing address-book value on order placement" (Luma and Hyvä CSP, physical and virtual) |
| `when-rendering-special-characters` | Browser: `customer-address-book-test.spec.ts` "should create, display, edit, clear and reload an optional address-book value" (Luma and Hyvä CSP); `CustomerAddressBookTest::testViewModelLoadsOnlyOwnedValuesAndShowsMissingRowsAsEmpty` |

Customer-address integration tests cover native address saving, validation, ownership and
clearing. Browser scenarios cover the Luma and Hyvä CSP forms, the server-side error,
checkout address switching and synchronization of a newly saved checkout address into the
address book ("should synchronize a newly saved checkout address into the address book").
