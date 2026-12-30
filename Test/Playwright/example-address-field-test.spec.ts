import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {test, expect} from '@loki/test';
import moduleConfig, {cartTypes, FIELD_ID, FIELD_LABEL, PREVIEW_ID, themes, withCart, withTheme} from './config/config';
import {placeOrder} from './helpers/checkout';

test.describe('Example address field test', () => {
    for (const theme of themes) {
      for (const cartType of cartTypes) {
        test.describe(`${theme.name} ${cartType}`, () => {
            test.beforeEach(async ({page, context}) => {
                await setupCheckout(page, context, withCart(withTheme(moduleConfig, theme), cartType));
            });

            test('should render the field in the customer section', async ({page}) => {
                const field = new Field(page, FIELD_ID);

                await expect(field.getLocator()).toBeVisible();
                await expect(field.getLocator()).toHaveValue('');
                await expect(field.getLocator()).toHaveAttribute('maxlength', '255');
                await expect(field.getLocator()).not.toHaveAttribute('required', /./);
                await expect(field.getLocator()).toHaveJSProperty('required', false);
                if (cartType === 'virtual') {
                    await expect(page.locator('#loki-checkout-shipping-address-firstname-field')).toHaveCount(0);
                    await expect(page.locator('#loki-checkout-billing-address-firstname-field')).toBeVisible();
                } else {
                    await expect(page.locator('#loki-checkout-shipping-address-firstname-field')).toBeVisible();
                }
                await expect(field.getLabelLocator()).toContainText(FIELD_LABEL);
                await expect(page.getById(PREVIEW_ID)).not.toContainText(FIELD_LABEL);
            });

            test('should show the saved value in the sidebar', async ({page}) => {
                const field = new Field(page, FIELD_ID);
                await field.fill('Example value');
                await field.expectValue('Example value');

                const preview = page.getById(PREVIEW_ID);
                await expect(preview).toContainText(FIELD_LABEL);
                await expect(preview).toContainText('Example value');
            });

            test('should hide the sidebar value after clearing the field', async ({page}) => {
                const field = new Field(page, FIELD_ID);
                await field.fill('Example value');

                const preview = page.getById(PREVIEW_ID);
                await expect(preview).toContainText('Example value');

                await field.fill('');

                await expect(preview).not.toContainText(FIELD_LABEL);
                await expect(preview).not.toContainText('Example value');
                await page.reload();
                await field.expectValue('');
                await expect(page.getById(PREVIEW_ID)).not.toContainText(FIELD_LABEL);
            });

            test('should keep the value after reloading the checkout', async ({page}) => {
                const field = new Field(page, FIELD_ID);
                await field.fill('Persistent value');

                await page.reload();
                await expect(page).toHaveTitle(/Checkout/);

                await field.expectValue('Persistent value');
                await expect(page.getById(PREVIEW_ID)).toContainText('Persistent value');
            });

            test('should not render HTML from the value in the sidebar', async ({page}) => {
                const field = new Field(page, FIELD_ID);
                await field.fill('<b>bold</b>');

                const preview = page.getById(PREVIEW_ID);
                await expect(preview).toContainText('bold');
                await expect(preview.locator('b')).toHaveCount(0);
            });

            test('should complete checkout with an optional empty example field', async ({page}) => {
                await placeOrder(page, cartType, '');
            });
        });
      }
    }
});
