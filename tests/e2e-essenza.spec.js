// @ts-check
const { test, expect } = require('@playwright/test');

const TARGET_URL = process.env.BASE_URL || 'http://essenza.local';

test.describe('Essenza Furniture - My Account Viewport & Card Grid Alignment', () => {

  const testViewports = [
    { name: 'Desktop (1440px)', width: 1440, height: 900 },
    { name: 'Laptop (1280px)',  width: 1280, height: 800 },
    { name: 'Tablet (768px)',   width: 768,  height: 1024 },
    { name: 'Mobile (375px)',   width: 375,  height: 667 },
  ];

  for (const vp of testViewports) {
    test(`Zero horizontal viewport overflow on My Account at ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(`${TARGET_URL}/my-account/`, { waitUntil: 'domcontentloaded' });

      const overflowMetrics = await page.evaluate(() => {
        const docWidth = document.documentElement.scrollWidth;
        const bodyWidth = document.body.scrollWidth;
        const winWidth = window.innerWidth;
        return {
          winWidth,
          docWidth,
          bodyWidth,
          overflow: (docWidth > winWidth) || (bodyWidth > winWidth),
        };
      });

      expect(
        overflowMetrics.overflow,
        `Horizontal overflow on ${vp.name}: doc=${overflowMetrics.docWidth}, body=${overflowMetrics.bodyWidth}, win=${overflowMetrics.winWidth}`
      ).toBe(false);
    });

    test(`All 3 dashboard cards stay within viewport boundaries at ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(`${TARGET_URL}/my-account/`, { waitUntil: 'domcontentloaded' });

      const cards = page.locator('.essenza-dashboard-card, .essenza-account-grid > *');
      const cardCount = await cards.count();

      if (cardCount >= 3) {
        for (let i = 0; i < cardCount; i++) {
          const card = cards.nth(i);
          const box = await card.boundingBox();
          if (box) {
            // Card must start within screen
            expect(box.x).toBeGreaterThanOrEqual(0);
            // Card right edge must not exceed screen width (+2px subpixel buffer)
            expect(box.x + box.width).toBeLessThanOrEqual(vp.width + 2);
          }
        }
      }
    });
  }

  test('Main account container structure complies with flexible row layout and min-width: 0 on content', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto(`${TARGET_URL}/my-account/`, { waitUntil: 'domcontentloaded' });

    const contentCol = page.locator('.woocommerce-MyAccount-content, .essenza-account-content');
    if (await contentCol.count() > 0) {
      const minWidth = await contentCol.first().evaluate(el => window.getComputedStyle(el).minWidth);
      expect(minWidth).toBe('0px');
    }
  });

});

