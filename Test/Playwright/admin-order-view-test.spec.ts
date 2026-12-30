import {setupCheckout} from '@loki/setup-checkout';
import {test, expect as baseExpect} from '@loki/test';
import type {Page} from '@playwright/test';
import moduleConfig, {cartTypes, FIELD_LABEL, themes, withCart, withTheme} from './config/config';
import {placeOrder} from './helpers/checkout';

const expect = baseExpect.configure({timeout: 60000});

async function loginAdmin(page: Page) {
    await page.goto('/admin');
    await page.locator('#username').fill(process.env.MAGENTO_ADMIN_USER || process.env.ADMIN_USER || 'admin@loki-checkout.com');
    await page.locator('#login').fill(process.env.MAGENTO_ADMIN_PASSWORD || process.env.ADMIN_PASSWORD || 'P@ssw0rd1234');
    await page.locator('.action-login').click();
    await expect(page.locator('.page-title')).toBeVisible();
    await expect(page).not.toHaveURL(/\/tfa\//);
}

async function clickAdminButton(page: Page, name: string) {
    await page.waitForLoadState('networkidle');
    const button = page.getByRole('button', {name, exact: true});
    await expect(button).toBeEnabled();
    await button.click();
}

async function openAdminOrder(page: Page, incrementId: string) {
    const ordersLink = page.locator('a[href*="/sales/order/index/"]');
    await expect(ordersLink).toHaveAttribute('href', /\/key\/[^/]+\//);
    await page.goto((await ordersLink.getAttribute('href'))!);
    await page.getByRole('button', {name: /Filters$/}).click();
    await page.locator('input[name="increment_id"]').fill(incrementId);
    await clickAdminButton(page, 'Apply Filters');
    const row = page.locator('tbody tr').filter({has: page.getByText(incrementId, {exact: true})});
    await expect(row).toHaveCount(1);
    await row.getByRole('link', {name: 'View', exact: true}).click();
    await expect(page.locator('.page-title')).toContainText(incrementId);
    await expect(page).toHaveURL(/\/key\/[^/]+\//);
}

async function expectExampleValue(page: Page, value: string) {
    const row = page.locator('tr', {has: page.locator('th', {hasText: FIELD_LABEL})});
    await expect(row).toHaveCount(1);
    await expect(row.locator('td')).toHaveText(value);
}

test.describe('Example address field in admin sales documents', () => {
    for (const theme of themes) {
        for (const cartType of cartTypes) {
            test(`should edit the order address and show the value on invoice${cartType === 'physical' ? ', shipment' : ''} and credit memo views (${theme.name} ${cartType})`, async ({page, context}) => {
                test.setTimeout(240000);
                await setupCheckout(page, context, withCart(withTheme(moduleConfig, theme), cartType));
                const original = `Original ${theme.name} ${cartType}`;
                const updated = `Edited ${theme.name} ${cartType}`;
                const incrementId = await placeOrder(page, cartType, original);
                if (!incrementId) {
                    return;
                }
                page.setCatchErrors(false);
                await loginAdmin(page);
                await openAdminOrder(page, incrementId);
                await expectExampleValue(page, original);
                const orderUrl = page.url();

                const address = page.locator(cartType === 'virtual' ? '.order-billing-address' : '.order-shipping-address');
                await address.getByRole('link', {name: 'Edit', exact: true}).click();
                await expect(page.locator('input[name="form_key"]').first()).not.toHaveValue('');
                await page.locator('[name="loki_quote_address_extended[example_address_field]"]').fill(updated);
                await clickAdminButton(page, 'Save Order Address');
                await expect(page.locator('.message-success')).toBeVisible();
                await page.goto(orderUrl);
                await expectExampleValue(page, updated);
                await page.reload();
                await expectExampleValue(page, updated);

                await clickAdminButton(page, 'Invoice');
                await clickAdminButton(page, 'Submit Invoice');
                await expect(page.locator('.message-success')).toBeVisible();
                await page.goto(orderUrl);
                await page.getByRole('link', {name: 'Invoices', exact: true}).click();
                await page.locator('#sales_order_view_tabs_order_invoices_content').getByRole('link', {name: 'View', exact: true}).click();
                await expectExampleValue(page, updated);

                if (cartType === 'physical') {
                    await page.goto(orderUrl);
                    await clickAdminButton(page, 'Ship');
                    await clickAdminButton(page, 'Submit Shipment');
                    await expect(page.locator('.message-success')).toBeVisible();
                    await page.goto(orderUrl);
                    await page.getByRole('link', {name: 'Shipments', exact: true}).click();
                    await page.locator('#sales_order_view_tabs_order_shipments_content').getByRole('link', {name: 'View', exact: true}).click();
                    await expectExampleValue(page, updated);
                }

                await page.goto(orderUrl);
                await clickAdminButton(page, 'Credit Memo');
                await clickAdminButton(page, 'Refund Offline');
                await expect(page.locator('.message-success')).toBeVisible();
                await page.goto(orderUrl);
                await page.getByRole('link', {name: 'Credit Memos', exact: true}).click();
                await page.locator('#sales_order_view_tabs_order_creditmemos_content').getByRole('link', {name: 'View', exact: true}).click();
                await expectExampleValue(page, updated);
            });
        }
    }
});
