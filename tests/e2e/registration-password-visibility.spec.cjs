const {test, expect} = require('playwright/test');

// Use a guest registration or checkout page with email and password registration enabled.
test.use({baseURL: process.env.QUIQQER_TEST_URL});

test('Weiter advances with the registration password visible', async ({page}) => {
    const passwordValue = 'Visible registration password 42!';
    await page.goto(process.env.QUIQQER_TEST_SIGNUP_PATH || '/Registrieren');
    const form = page.locator('form[name="quiqqer-fu-registrationSignUp-email"]');

    // Stop at the registration boundary when the shop does not request an address.
    await page.evaluate(value => new Promise((resolve, reject) => {
        require(['package/quiqqer/frontend-users/bin/Registration'], registration => {
            registration.register = async (registrar, data) => ({
                message: {success: data.password === value ? 'Test registration received' : 'Unexpected password'}
            });
            resolve();
        }, reject);
    }), passwordValue);

    await form.locator('[name="email"]').fill('signup-visibility@example.org');
    await form.locator('[name="email-next"]').click();
    const fullnameNext = form.locator('[name="fullname-next"]');
    if (await fullnameNext.count()) {
        await form.locator('[name="firstname"]').fill('Test');
        const lastname = form.locator('[name="lastname"]');
        if (await lastname.count()) {
            await lastname.fill('Registration');
        }
        await fullnameNext.click();
    }

    const password = form.locator('[data-name="password"]');
    const toggle = form.locator('[data-name="password-toggle"]');
    await password.fill(passwordValue);
    await password.press('Tab');
    await expect(toggle).toBeFocused();
    await page.keyboard.press('Space');
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');
    await expect(password).toHaveAttribute('type', 'text');
    await expect(password).toHaveValue(passwordValue);

    await form.locator('[name="create-account"]').click();
    const address = page.locator('.qui-window-simpleWindow--address form[name="address"]');
    await expect(address.or(page.getByText('Test registration received', {exact: true}))).toBeVisible();
});
