# Loki_QuoteAddressExtendedExample

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki-checkout/magento2-quote-address-extended-example)

</div>
<!-- badges.specs.end -->


## Installation
Install this package via composer:
```bash
composer require loki-checkout/magento2-quote-address-extended-example
```

Next, enable this module:
```bash
bin/magento module:enable Loki_QuoteAddressExtended Loki_QuoteAddressExtendedExample
bin/magento setup:upgrade
bin/magento cache:clean
```


The example requires `Loki_QuoteAddressExtended` **1.0.1 or later within 1.x**.
Its repositories, customer-address synchronization, admin editing and address-format
variables provide the underlying behavior. Enable the package's dependencies as well.

## Usage
Example module for `Loki_QuoteAddressExtended`. It adds a column `example_address_field` to the tables `loki_quote_address_extended` and `loki_customer_address_extended` and shows it:

- as an optional field in the Loki Checkout, below the customer gender; the value is stored with the shipping address (or the billing address for virtual quotes), using the block argument `address_type` set to `auto`;
- in the checkout sidebar (when filled in);
- in optional order, invoice, shipment and credit memo email templates, selected separately by the merchant;
- on the admin order, invoice, shipment and credit memo pages;
- as an editable field on the admin order address edit page (declared in `etc/di.xml` via `Loki\QuoteAddressExtended\Config\AdminFields`).

Because the column also exists in `loki_customer_address_extended`, its value is copied between the customer address book and the checkout. The address-book field is optional and accepts at most 255 characters. It uses the existing extended-address table, not a customer EAV attribute.

### Merchant configuration and upgrades

- [Email templates and migration from 0.0.1](docs/email-templates.md): the eight example templates are opt-in. Core template IDs, saved selections and theme templates are not overwritten. Review selections in every store view when upgrading.
- [Customer address book](docs/customer-address-book.md): create, edit, clear and display the field on Luma and Hyvä CSP.
- [Address formats](docs/address-formats.md): opt in to customer order, print and PDF output by adding the parent's variable to your existing formats. Installation does not replace merchant formats.

The email templates are based on Magento 2.4.9; review them against your installed
Magento version and any theme customizations. Selecting an example email does not
merge it with templates supplied by `Loki_QuoteExtendedExample` or another module.
For combined fields, create a merchant-owned template containing both sets of variables.

Multishipping is not supported by the parent module.

### Acceptance coverage

The [user stories](stories/) describe the supported behavior and map each scenario
to automated tests. Integration tests exercise this example's actual column and
component; browser tests cover the storefront and admin workflows.


## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_QuoteAddressExtendedExample/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_QuoteAddressExtendedExample/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_QuoteAddressExtendedExample/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_QuoteAddressExtendedExample/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiExtensions/Loki_QuoteAddressExtendedExample/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
