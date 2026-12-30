import {Field, PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {stopBeforeLiveTest} from '@loki/helper/env';
import {test, expect} from '@loki/test';
import merge from '@loki/util/merge';
import type {Page} from '@playwright/test';
import {randomUUID} from 'node:crypto';
import moduleConfig, {cartTypes, FIELD_ID, FIELD_LABEL, PREVIEW_ID, themes, withCart, withTheme} from './config/config';
import {placeOrder} from './helpers/checkout';

const addressField = (page: Page) => page.locator('#example_address_field[name="example_address_field"]');

async function saveAddress(page: Page) {
    await expect(page.locator('form input[name="form_key"]').first()).not.toHaveValue('');
    const saveButton = page.getByRole('button', {name: 'Save Address', exact: true});
    await saveButton.focus();
    await expect(saveButton).toBeFocused();
    await saveButton.press('Enter');
    await expect(page).toHaveURL(/\/customer\/address\/(?:index\/?)?$/);
    await expect(page.getByText('You saved the address.', {exact: true})).toBeVisible();
}

async function createAddress(page: Page, value: string, street: string): Promise<string> {
    await page.goto('/customer/address/');
    const previousLinks = await page.locator('a[href*="/customer/address/edit/id/"]').evaluateAll(
        links => links.map(link => (link as HTMLAnchorElement).href),
    );
    await page.goto('/customer/address/new/');
    await expect(addressField(page)).toBeVisible();
    await expect(addressField(page)).toHaveValue('');
    await expect(addressField(page)).toHaveAttribute('maxlength', '255');
    await expect(addressField(page)).toHaveAttribute('form', 'form-validate');
    await expect(addressField(page)).toHaveAccessibleName(FIELD_LABEL);
    expect(await addressField(page).evaluate((input: HTMLInputElement) => input.form?.id)).toBe('form-validate');
    await expect(addressField(page)).toHaveJSProperty('required', false);
    await expect(page.locator('label[for="example_address_field"]')).toContainText(FIELD_LABEL);
    await page.locator('[name="firstname"]').fill('Example');
    await page.locator('[name="lastname"]').fill('Customer');
    await page.locator('[name="telephone"]').fill('0123456789');
    await page.locator('#street_1').fill(street);
    await page.locator('[name="country_id"]').selectOption('NL');
    const region = page.locator('input[name="region"]');
    await region.waitFor({state: 'visible', timeout: 3000}).then(() => region.fill('Utrecht'), () => undefined);
    await page.locator('[name="city"]').fill('Baarn');
    await page.locator('[name="postcode"]').fill('1234 AB');
    await addressField(page).fill(value);
    await saveAddress(page);
    const links = await page.locator('a[href*="/customer/address/edit/id/"]').evaluateAll(
        elements => elements.map(link => (link as HTMLAnchorElement).href),
    );
    const newLinks = [...new Set(links.filter(link => !previousLinks.includes(link)))];
    expect(newLinks).toHaveLength(1);
    return newLinks[0];
}

test.describe('Example field in customer address book', () => {
    for (const theme of themes) {
        test(`should create, display, edit, clear and reload an optional address-book value (${theme.name})`, async ({page, context}) => {
            const config = merge(withTheme(moduleConfig, theme), {
                customer: {login: true, save_addresses: false, email: `address-book-${randomUUID()}@example.com`},
            });
            await setupCheckout(page, context, withCart(config, 'physical'));
            const editUrl = await createAddress(page, '', 'Optional Street 12');
            const addressId = editUrl.match(/\/id\/(\d+)/)![1];
            const displayedValue = page.locator(`[data-example-address-id="${addressId}"]`);
            await page.goto(editUrl);
            await expect(addressField(page)).toHaveValue('');
            await addressField(page).fill('Address book value');
            await saveAddress(page);
            await expect(displayedValue).toHaveText('Address book value');
            await page.goto(editUrl);
            await page.reload();
            await expect(addressField(page)).toHaveValue('Address book value');
            await addressField(page).fill('Edited address value');
            await saveAddress(page);
            await expect(displayedValue).toHaveText('Edited address value');
            await expect(page.locator('main')).not.toContainText('Address book value');
            await page.goto(editUrl);
            await expect(addressField(page)).toHaveValue('Edited address value');
            const markup = '<b>bold</b> & "quoted"';
            await addressField(page).fill(markup);
            await saveAddress(page);
            await expect(displayedValue).toHaveText(markup);
            await expect(displayedValue.locator('b')).toHaveCount(0);
            await page.goto(editUrl);
            await expect(addressField(page)).toHaveValue(markup);
            const attemptedValue = 'x'.repeat(256);
            await addressField(page).evaluate((input: HTMLInputElement, value: string) => {
                input.value = value;
                input.form!.submit();
            }, attemptedValue);
            const serverError = page.getByText('Example address field must be text of at most 255 characters.', {exact: true});
            await expect(serverError).toBeVisible({timeout: 30000});
            await expect(page.getByRole('alert').filter({hasText: 'Example address field must be text of at most 255 characters.'})).toBeVisible();
            await expect(addressField(page)).toHaveValue(attemptedValue);
            await addressField(page).focus();
            await expect(addressField(page)).toBeFocused();
            await addressField(page).press('ControlOrMeta+A');
            await addressField(page).press('Backspace');
            await page.keyboard.insertText('Recovered address value');
            await saveAddress(page);
            await expect(displayedValue).toHaveText('Recovered address value');
            await page.goto(editUrl);
            await expect(addressField(page)).toHaveValue('Recovered address value');
            await addressField(page).fill('');
            await saveAddress(page);
            await expect(displayedValue).toBeEmpty();
            await expect(page.locator('main')).not.toContainText('Edited address value');
            await page.goto(editUrl);
            await page.reload();
            await expect(addressField(page)).toHaveValue('');
        });

        for (const cartType of cartTypes) {
            test(`should switch saved addresses without overwriting an existing address-book value on order placement (${theme.name} ${cartType})`, async ({page, context}) => {
                test.setTimeout(180000);
                const config = merge(withTheme(moduleConfig, theme), {
                    customer: {login: true, save_addresses: false, email: `address-sync-${randomUUID()}@example.com`},
                });
                await setupCheckout(page, context, withCart(config, cartType));
                const firstUrl = await createAddress(page, 'First saved value', 'First Street 12');
                const secondUrl = await createAddress(page, 'Second saved value', 'Second Street 34');
                const firstId = firstUrl.match(/\/id\/(\d+)/)![1];
                const secondId = secondUrl.match(/\/id\/(\d+)/)![1];
                await page.goto('/checkout/');
                const type = cartType === 'virtual' ? 'billing' : 'shipping';
                const select = page.locator(`#loki-checkout-${type}-address-select-field`);
                await select.focus();
                await select.selectOption(secondId);
                await new Field(page, FIELD_ID).expectValue('Second saved value');
                await expect(select).toBeFocused();
                await expect(page.getById(PREVIEW_ID)).toContainText('Second saved value');
                await select.selectOption(firstId);
                await new Field(page, FIELD_ID).expectValue('First saved value');
                await expect(page.getById(PREVIEW_ID)).not.toContainText('Second saved value');
                await select.selectOption(secondId);
                await new Field(page, FIELD_ID).expectValue('Second saved value');
                await page.reload();
                await expect(select).toHaveValue(secondId);
                await new Field(page, FIELD_ID).expectValue('Second saved value');
                await new Field(page, FIELD_ID).fill('Updated during checkout');
                if (cartType === 'physical') {
                    await new ShippingMethod(page, 'flatrate_flatrate').select();
                }
                await new PaymentMethod(page, 'checkmo').select();
                if (stopBeforeLiveTest(test)) {
                    return;
                }
                await new PlaceOrderButton(page).click();
                await new SuccessPage(page).expectToBeLoaded();
                await page.goto(secondUrl);
                await expect(addressField(page)).toHaveValue('Second saved value');
                await page.goto(firstUrl);
                await expect(addressField(page)).toHaveValue('First saved value');
                await page.goto('/customer/address/');
                await expect(page.locator('main')).toContainText('Second saved value');
                await expect(page.locator('main')).not.toContainText('Updated during checkout');
            });

            test(`should synchronize a newly saved checkout address into the address book (${theme.name} ${cartType})`, async ({page, context}) => {
                test.setTimeout(180000);
                const config = merge(withTheme(moduleConfig, theme), {
                    customer: {login: true, save_addresses: false, email: `address-new-${randomUUID()}@example.com`},
                });
                await setupCheckout(page, context, withCart(config, cartType));
                const type = cartType === 'virtual' ? 'billing' : 'shipping';
                await page.locator(`#loki-checkout-${type}-address-save-in-address-book-field`).check();
                const incrementId = await placeOrder(page, cartType, 'New checkout address value', true);
                if (!incrementId) {
                    return;
                }
                await page.goto('/customer/address/');
                await expect(page.locator('main')).toContainText('New checkout address value');
                await page.locator('a[href*="/customer/address/edit/id/"]').first().click();
                await expect(addressField(page)).toHaveValue('New checkout address value');
                await page.reload();
                await expect(addressField(page)).toHaveValue('New checkout address value');
            });
        }
    }
});
