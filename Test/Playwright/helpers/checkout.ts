import {Field, PaymentMethod, PlaceOrderButton, ShippingMethod, SuccessPage} from '@loki-checkout/checkout-objects';
import {stopBeforeLiveTest} from '@loki/helper/env';
import {test, expect} from '@loki/test';
import type {Page} from '@playwright/test';
import {CartType, FIELD_ID} from '../config/config';

export async function placeOrder(page: Page, cartType: CartType, value: string, loggedIn = false): Promise<string | undefined> {
    const addressType = cartType === 'virtual' ? 'billing' : 'shipping';
    if (!loggedIn) {
        await new Field(page, 'customer.email').fill('quote-address-example@example.com');
    }
    for (const [name, content] of Object.entries({
        firstname: 'Jane', lastname: 'Doe', street0: 'Amalialaan',
        street1: '126', postcode: '1234 AB', city: 'Baarn', telephone: '0123456789',
    })) {
        await new Field(page, `${addressType}.${name}`).fill(content);
    }
    await new Field(page, FIELD_ID).fill(value);
    if (cartType === 'physical') {
        await new ShippingMethod(page, 'flatrate_flatrate').select();
    }
    await new PaymentMethod(page, 'checkmo').select();
    if (stopBeforeLiveTest(test)) {
        return;
    }
    await new PlaceOrderButton(page).click();
    await new SuccessPage(page).expectToBeLoaded();
    const match = (await page.locator('body').innerText()).match(/order (?:#|number)(?: is)?:?\s*([A-Za-z0-9-]+?)\.?(?:\s|$)/i);
    expect(match, 'Order number on success page').not.toBeNull();
    return match![1];
}
