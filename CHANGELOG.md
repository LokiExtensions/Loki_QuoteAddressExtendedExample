# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 30 December 2026
### Added
- Optional example field in the customer address book on Luma and Hyvä CSP: create, edit, clear and display it, with server-side validation (text of at most 255 characters) and access limited to the customer's own addresses
- Guides for opting in to the example field in the customer order, print and PDF address formats, without overwriting existing formats

### Changed
- BREAKING: the eight example sales email templates are now opt-in. They use unique IDs starting with `loki_quote_address_extended_example_` and no longer replace Magento's core sales email templates or theme overrides. Select the "Loki Example" templates in the sales email settings to keep the field in emails (see docs/email-templates.md)
- Require Loki_QuoteAddressExtended 1.0.1 or later

### Fixed
- The example field and the sidebar kept the value of the previously selected saved address after switching addresses in the checkout

## [0.0.1] - 27 November 2026
### Added
- Example field `example_address_field` in the Loki Checkout (below the gender field), stored with the shipping address (or billing address for virtual quotes)
- Show the example field in the checkout sidebar when filled in
- Show the example field on the admin order, invoice, shipment and credit memo pages
- Show the example field in the order, invoice, shipment and credit memo emails (overriding the core email templates)
- Example field in the customer address book table and editable on the admin order address form
