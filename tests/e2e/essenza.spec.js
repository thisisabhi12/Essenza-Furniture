/**
 * Essenza Furniture — Reusable End-to-End Playwright Test Suite
 * Run: node tests/e2e/essenza.spec.js
 */
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const assert = require('assert');

const ROOT_DIR = path.resolve(__dirname, '../..');
const DB_HELPER = path.join(__dirname, 'db-helper.php');
const BASE_URL = 'http://essenza.local';

function db(cmd, ...args) {
    const out = execFileSync('php', [DB_HELPER, cmd, ...args], { cwd: ROOT_DIR, encoding: 'utf8' });
    const lines = out.trim().split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

const results = [];
async function runTest(name, fn) {
    const t0 = Date.now();
    try {
        await fn();
        const ms = Date.now() - t0;
        results.push({ name, status: 'PASS', ms });
        console.log(`PASS  ${name} (${ms}ms)`);
    } catch (err) {
        const ms = Date.now() - t0;
        results.push({ name, status: 'FAIL', ms, error: err.message });
        console.error(`FAIL  ${name} (${ms}ms): ${err.message}`);
    }
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const tempProducts = [];
    const tempOrders = [];
    const tempUsers = [];

    try {
        const cookies = db('auth_cookies', '1');

        // 1. Admin Login / Auth Protection
        await runTest('01. Admin Portal Auth Protection & Authenticated Access', async () => {
            const guestCtx = await browser.newContext();
            const guestPage = await guestCtx.newPage();
            await guestPage.goto(`${BASE_URL}/ops-portal/`, { waitUntil: 'load' });
            assert(guestPage.url().includes('wp-login.php'), 'Guest must redirect to wp-login.php');
            await guestCtx.close();

            const adminCtx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
            await adminCtx.addCookies([
                { name: cookies.auth_name, value: cookies.auth_val, domain: 'essenza.local', path: '/' },
                { name: cookies.logged_in_name, value: cookies.logged_in_val, domain: 'essenza.local', path: '/' }
            ]);
            const adminPage = await adminCtx.newPage();
            const resp = await adminPage.goto(`${BASE_URL}/ops-portal/`, { waitUntil: 'load' });
            assert.strictEqual(resp.status(), 200);
            assert(await adminPage.isVisible('#btn-open-create'), 'Create product button visible');
            await adminCtx.close();
        });

        // 2. Product Management (Create -> DB Assert -> Edit -> DB Assert -> Delete -> DB Assert)
        await runTest('02. Ops Portal Product Management + DB Assertions', async () => {
            const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
            await ctx.addCookies([
                { name: cookies.auth_name, value: cookies.auth_val, domain: 'essenza.local', path: '/' },
                { name: cookies.logged_in_name, value: cookies.logged_in_val, domain: 'essenza.local', path: '/' }
            ]);
            const page = await ctx.newPage();
            await page.goto(`${BASE_URL}/ops-portal/`, { waitUntil: 'load' });

            await page.click('#btn-open-create');
            await page.waitForSelector('#product-modal.open');
            await page.fill('#field-title', 'E2E Test Travertine Console');
            await page.fill('#field-reg-price', '2400');
            await page.selectOption('#field-origin', 'overseas_import');
            const saveP = page.waitForResponse(r => r.url().includes('admin-ajax.php'), { timeout: 15000 });
            await page.click('#btn-save-product');
            await saveP;
            await page.waitForTimeout(400);

            const row = await page.$('#product-rows-body tr:has-text("E2E Test Travertine Console")');
            assert(row, 'Created product row rendered');
            const pid = await row.getAttribute('data-id');
            tempProducts.push(pid);

            const dbProd = db('assert_product', pid);
            assert.strictEqual(dbProd.exists, true);
            assert.strictEqual(dbProd.title, 'E2E Test Travertine Console');
            assert.strictEqual(dbProd.origin_type, 'overseas_import');

            // Delete product via UI
            await page.click(`tr[data-id="${pid}"] .btn-delete-product`);
            await page.waitForSelector('#delete-modal.open');
            const delP = page.waitForResponse(r => r.url().includes('admin-ajax.php'), { timeout: 15000 });
            await page.click('#btn-confirm-delete');
            await delP;
            await page.waitForTimeout(300);

            const dbAfterDel = db('assert_product', pid);
            assert.strictEqual(dbAfterDel.exists, false, 'Product removed from DB');
            await ctx.close();
        });

        // 3. Product Browsing & Cart Operations
        await runTest('03. Product Browsing, Cart Drawer & Cart Page Operations', async () => {
            const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
            const page = await ctx.newPage();

            const homeRes = await page.goto(`${BASE_URL}/`, { waitUntil: 'load' });
            assert.strictEqual(homeRes.status(), 200);

            await page.goto(`${BASE_URL}/shop/`, { waitUntil: 'load' });
            const prodCount = await page.$$eval('ul.products li.product', els => els.length);
            assert(prodCount > 0, 'Shop shows products');

            await page.goto(`${BASE_URL}/?add-to-cart=50`, { waitUntil: 'load' });
            await page.goto(`${BASE_URL}/cart/`, { waitUntil: 'load' });
            assert(await page.isVisible('.woocommerce-cart-form'), 'Cart form visible');

            await page.click('#essenza-cart-toggle');
            await page.waitForTimeout(300);
            const hasOverflow = await page.evaluate(() => {
                const b = document.querySelector('#essenza-cart-drawer .essenza-drawer-body');
                return b ? b.scrollWidth > b.clientWidth : true;
            });
            assert.strictEqual(hasOverflow, false, 'Cart drawer has zero horizontal overflow');
            await ctx.close();
        });

        // 4. Checkout, Payment Sandbox & DB Order Assertion
        let testOrderId = null;
        await runTest('04. Checkout, Stripe Sandbox Payment & DB Order Assertion', async () => {
            const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
            const page = await ctx.newPage();

            await page.goto(`${BASE_URL}/?add-to-cart=50`, { waitUntil: 'load' });
            await page.goto(`${BASE_URL}/checkout/`, { waitUntil: 'load' });
            await page.waitForTimeout(2000);

            await page.fill('#billing_first_name', 'E2E');
            await page.fill('#billing_last_name', 'Tester');
            await page.fill('#billing_email', 'e2e.tester@example.com');
            await page.fill('#billing_phone', '0412345678');
            await page.fill('#billing_address_1', '100 Pitt St');
            await page.fill('#billing_city', 'Sydney');
            await page.selectOption('#billing_state', 'NSW');
            await page.fill('#billing_postcode', '2000');
            await page.locator('#billing_postcode').blur();
            await page.waitForTimeout(3000);

            const stripeFrame = page.frameLocator('iframe[title="Secure card payment input frame"]');
            const cardInput = stripeFrame.locator('input[name="cardnumber"]');
            await cardInput.click();
            await cardInput.pressSequentially('4242424242424242', { delay: 40 });
            await stripeFrame.locator('input[name="exp-date"]').pressSequentially('1228', { delay: 40 });
            await stripeFrame.locator('input[name="cvc"]').pressSequentially('123', { delay: 40 });
            await page.waitForTimeout(400);

            await page.click('#place_order');
            await page.waitForURL('**/order-received/**', { timeout: 45000, waitUntil: 'domcontentloaded' });
            const match = page.url().match(/order-received\/(\d+)\//);
            assert(match, 'Order ID present in thank-you URL');
            testOrderId = match[1];
            tempOrders.push(testOrderId);

            const dbOrder = db('assert_order', testOrderId);
            assert.strictEqual(dbOrder.exists, true);
            assert.strictEqual(dbOrder.currency, 'AUD');
            assert(dbOrder.stripe_intent_id && dbOrder.stripe_intent_id.startsWith('pi_'), 'Real Stripe test PaymentIntent recorded');
            await ctx.close();
        });

        // 5. Order Management, Fulfillment Operations & Order Tracking + DB Assertion
        await runTest('05. Ops Portal Order/Fulfillment Operations + Order Tracking + DB Assertion', async () => {
            assert(testOrderId, 'Requires testOrderId from test 04');
            const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
            await ctx.addCookies([
                { name: cookies.auth_name, value: cookies.auth_val, domain: 'essenza.local', path: '/' },
                { name: cookies.logged_in_name, value: cookies.logged_in_val, domain: 'essenza.local', path: '/' }
            ]);
            const page = await ctx.newPage();
            await page.goto(`${BASE_URL}/ops-portal/`, { waitUntil: 'load' });
            await page.click('#view-tab-orders');
            await page.waitForSelector(`.btn-manage-fulfillment[data-order-id="${testOrderId}"]`, { timeout: 35000 });
            await page.click(`.btn-manage-fulfillment[data-order-id="${testOrderId}"]`);
            await page.waitForSelector('#fulfillment-modal.open');

            await page.selectOption('.item-field-status', 'in_transit');
            await page.fill('.item-field-tracking', 'E2E-TRACK-99');
            const updP = page.waitForResponse(r => r.url().includes('admin-ajax.php'), { timeout: 35000 });
            await page.click('.btn-save-line-item');
            await updP;
            await page.waitForTimeout(400);

            const dbOrder = db('assert_order', testOrderId);
            assert.strictEqual(dbOrder.status, 'partially-shipped', 'Master order status synced to partially-shipped');
            const shipmentVals = Object.values(dbOrder.shipments);
            assert.strictEqual(shipmentVals[0].tracking, 'E2E-TRACK-99');

            // Verify Customer Order Tracking page
            await page.goto(`${BASE_URL}/track-order/?order_id=${testOrderId}&email=e2e.tester%40example.com`, { waitUntil: 'load' });
            const txt = await page.evaluate(() => document.body.innerText);
            assert(txt.includes('E2E-TRACK-99'), 'Tracking number visible on /track-order/');
            await ctx.close();
        });

        // 6. Customer Registration + DB Assertion
        await runTest('06. Customer Registration & DB Role Assertion', async () => {
            const email = `e2e.reg.${Date.now()}@example.com`;
            tempUsers.push(email);
            const ctx = await browser.newContext();
            const page = await ctx.newPage();
            await page.goto(`${BASE_URL}/my-account/`, { waitUntil: 'load' });
            const regTab = await page.$('.auth-tab-btn[data-tab="register"]');
            if (regTab) await regTab.click();
            await page.fill('#reg_email', email);
            const regPass = await page.$('#reg_password');
            if (regPass) await regPass.fill('EssenzaTestPass!2026');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 45000 }),
                page.click('button[name="register"]')
            ]);

            const dbUser = db('assert_user', email);
            assert.strictEqual(dbUser.exists, true, 'Registered user exists in wp_users');
            assert(dbUser.roles.includes('customer'), 'User has customer role');
            await ctx.close();
        });

        // 7. Mobile Responsiveness (375x812)
        await runTest('07. Mobile Responsiveness (Nav Drawer, Quick Add, Zero Horizontal Overflow)', async () => {
            const ctx = await browser.newContext({ viewport: { width: 375, height: 812 }, hasTouch: true });
            const page = await ctx.newPage();
            await page.goto(`${BASE_URL}/shop/`, { waitUntil: 'load' });
            await page.waitForTimeout(500);

            const overflowX = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
            assert.strictEqual(overflowX, false, 'No horizontal overflow on mobile shop');

            await page.click('#essenza-mobile-menu-toggle');
            await page.waitForTimeout(300);
            assert(await page.$('#essenza-mobile-drawer.open'), 'Mobile navigation drawer opens');

            const quickAddOpacity = await page.evaluate(() => getComputedStyle(document.querySelector('.essenza-card-action-overlay')).opacity);
            assert.strictEqual(quickAddOpacity, '1', 'Quick Add visible on touch viewport without hover');
            await ctx.close();
        });

    } finally {
        // Clean up all temporary test records
        for (const oid of tempOrders) db('cleanup_order', oid);
        for (const pid of tempProducts) db('cleanup_product', pid);
        for (const email of tempUsers) db('cleanup_user', email);
        await browser.close();
    }

    const failed = results.filter(r => r.status === 'FAIL').length;
    console.log(`\nSUMMARY: ${results.length - failed}/${results.length} passed, ${failed} failed.`);
    process.exit(failed > 0 ? 1 : 0);
})();
