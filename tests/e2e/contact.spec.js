const { test, expect } = require('@playwright/test');

const send = (page) => page.getByRole('button', { name: 'Odoslať správu' });

async function fill(page) {
    await page.getByLabel('Meno a priezvisko').fill('Jana Testovacia');
    await page.getByLabel('E-mail').fill('jana@example.com');
    await page.getByLabel('Správa', { exact: true }).fill('Potrebujem ADR nálepky na 20 sudov.');
}

test.beforeEach(({ page }) => page.goto('/sk/kontakt'));

test('fields help the browser and are large enough for a phone', async ({ page }) => {
    for (const [id, autocomplete] of [['name', 'name'], ['email', 'email'], ['phone', 'tel'], ['company', 'organization']]) {
        await expect(page.locator(`#cf-${id}`)).toHaveAttribute('autocomplete', autocomplete);
    }
    for (const control of await page.locator('[data-contact-form] [aria-describedby], [data-contact-form] button').all()) {
        const { height, size } = await control.evaluate((el) => ({ height: el.offsetHeight, size: parseFloat(getComputedStyle(el).fontSize) }));
        expect(height).toBeGreaterThanOrEqual(44);
        expect(size).toBeGreaterThanOrEqual(16); // smaller text makes iOS zoom in on focus
    }
});

test('an empty form shows a summary that leads to the fields', async ({ page }) => {
    await send(page).click();

    const summary = page.getByRole('alert');
    await expect(summary).toBeFocused();
    await expect(summary.getByRole('link')).toHaveCount(3);
    await expect(page.locator('#cf-name')).toHaveAttribute('aria-invalid', 'true');

    await summary.getByRole('link', { name: 'Napíšte svoje meno.' }).click();
    await expect(page.locator('#cf-name')).toBeFocused();
});

test('an error appears on leaving the field and goes as soon as it is fixed', async ({ page }) => {
    await page.locator('#cf-email').fill('jana@firma');
    await expect(page.locator('#cf-email-error')).toBeHidden();
    await page.locator('#cf-email').blur();
    await expect(page.locator('#cf-email-error')).toHaveText('Napíšte e-mail v tvare meno@firma.sk.');

    await page.locator('#cf-email').fill('jana@firma.sk');
    await expect(page.locator('#cf-email-error')).toBeHidden();
});

test('the click on the button is not lost when leaving a field shows an error', async ({ page }) => {
    await page.locator('#cf-message').fill('Hi');
    await send(page).click();
    await expect(page.getByRole('alert')).toBeFocused();
});

test('a sent message is confirmed, announced and focused', async ({ page }) => {
    await fill(page);
    await send(page).click();

    const done = page.getByRole('status');
    await expect(done).toContainText('Odpovieme na adresu jana@example.com.');
    await expect(done).toBeFocused();
    await expect(done).toBeInViewport();
});

test('the button locks while sending', async ({ page }) => {
    // Hold the page where it is, as a slow connection would.
    await page.locator('[data-contact-form]').evaluate((form) => form.addEventListener('submit', (e) => e.preventDefault()));
    await fill(page);
    await send(page).click();
    await expect(page.getByRole('button', { name: 'Odosielam…' })).toBeDisabled();
});

test('without JavaScript the server says the same', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false, baseURL });
    const page = await context.newPage();
    await page.goto('/sk/kontakt');
    await send(page).click();

    await expect(page.getByRole('alert')).toBeVisible();
    await expect(page.locator('#cf-name-error')).toHaveText('Napíšte svoje meno.');
    await context.close();
});

test('nothing scrolls sideways on a narrow phone', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 700 });
    await send(page).click();
    expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBe(0);
});
