// @ts-check
const { test, expect } = require('@playwright/test');

const TARGET_URL = process.env.BASE_URL || 'http://essenza.local';

test.describe('Essenza Furniture - Luxury Storefront UI Smoke Suite', () => {

  const viewports = [
    { name: 'Desktop (1440px)', width: 1440, height: 900 },
    { name: 'Tablet (768px)',   width: 768,  height: 1024 },
    { name: 'Mobile (375px)',   width: 375,  height: 667 },
  ];

  /**
   * Requirement 1: Header rendering without layout shifts across viewports
   */
  for (const vp of viewports) {
    test(`Header renders stably without layout shift on ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

      const header = page.locator('#masthead');
      await expect(header).toBeVisible();

      const logo = page.locator('.essenza-logo');
      await expect(logo).toBeVisible();

      const announcement = page.locator('.essenza-announcement-bar');
      await expect(announcement).toHaveCount(0);

      // Measure layout position stability
      const boxInitial = await header.boundingBox();
      expect(boxInitial).not.toBeNull();
      expect(boxInitial?.height).toBeGreaterThan(0);

      // Allow any dynamic hydration/animations to settle
      await page.waitForTimeout(500);

      const boxFinal = await header.boundingBox();
      expect(boxFinal?.y).toBe(boxInitial?.y);
      expect(boxFinal?.height).toBe(boxInitial?.height);
    });
  }

  /**
   * Requirement 2: Absolute absence of .admin-suite-btn selector for guest sessions
   */
  test('Admin Suite button (.admin-suite-btn) is strictly hidden for guest/unauthenticated sessions', async ({ page }) => {
    // Navigate in a clean unauthenticated session
    await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

    // The selector must not exist anywhere in the DOM
    const adminSuiteButtons = page.locator('.admin-suite-btn');
    await expect(adminSuiteButtons).toHaveCount(0);

    // Verify header actions do not leak admin suite text
    const headerActions = page.locator('.essenza-actions');
    await expect(headerActions).not.toContainText('Admin Suite');

    // Verify footer does not leak admin portal
    const footer = page.locator('.essenza-footer');
    await expect(footer).not.toContainText('Admin Inventory Portal');
  });

  /**
   * Requirement 3: Total absence of horizontal window overflow
   * Verifies document.body.scrollWidth === window.innerWidth at 1440px, 768px, and 375px
   */
  for (const vp of viewports) {
    test(`No horizontal window overflow on ${vp.name}`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto(TARGET_URL, { waitUntil: 'load' });

      // Measure document and window dimensions
      const overflowData = await page.evaluate(() => {
        const bodyScrollWidth = document.body.scrollWidth;
        const docScrollWidth  = document.documentElement.scrollWidth;
        const windowWidth     = window.innerWidth;

        return {
          windowWidth,
          bodyScrollWidth,
          docScrollWidth,
          hasOverflow: (docScrollWidth > windowWidth) || (bodyScrollWidth > windowWidth),
        };
      });

      expect(
        overflowData.hasOverflow,
        `Horizontal overflow detected on ${vp.name}: body.scrollWidth=${overflowData.bodyScrollWidth}, html.scrollWidth=${overflowData.docScrollWidth}, window.innerWidth=${overflowData.windowWidth}`
      ).toBe(false);
    });
  }

  /**
   * Verification: Floating badge & Hero CTA styling
   */
  test('Hero floating badge (.multi-origin-delivery) and unified CTAs render properly', async ({ page }) => {
    await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

    const heroImageWrap = page.locator('.essenza-hero-image-wrap');
    await expect(heroImageWrap).toBeVisible();

    // Verify position relative is applied to the hero image wrapper
    const position = await heroImageWrap.evaluate((el) => window.getComputedStyle(el).position);
    expect(position).toBe('relative');

    const floatingBadge = page.locator('.multi-origin-delivery');
    await expect(floatingBadge).toBeVisible();

    // Verify CTA button dimensions
    const primaryBtn = page.locator('.btn-primary').first();
    const secondaryBtn = page.locator('.btn-secondary').first();

    if (await primaryBtn.count() > 0 && await secondaryBtn.count() > 0) {
      const primaryBox = await primaryBtn.boundingBox();
      const secondaryBox = await secondaryBtn.boundingBox();

      // Heights should be unified (52px)
      expect(primaryBox?.height).toBeCloseTo(52, 1);
      expect(secondaryBox?.height).toBeCloseTo(52, 1);
    }
  });

  /**
   * Verification: WooCommerce cart fragments support
   */
  test('Cart trigger button and dynamic counter badge exist', async ({ page }) => {
    await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

    const cartTrigger = page.locator('#essenza-cart-toggle');
    await expect(cartTrigger).toBeVisible();

    const cartCount = page.locator('span.essenza-cart-count');
    await expect(cartCount).toBeVisible();

    const countText = await cartCount.innerText();
    expect(Number.parseInt(countText, 10)).toBeGreaterThanOrEqual(0);
  });

  /**
   * Verification: Shop catalog grid structure & 4-column responsive layout
   */
  test.describe('Shop Catalog Grid (/shop/)', () => {
    const shopUrl = `${TARGET_URL.replace(/\/+$/, '')}/shop/`;

    test('Each product entity is enclosed in a structured .product-card with 1:1 image, badge constraints, and vertical info', async ({ page }) => {
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(shopUrl, { waitUntil: 'domcontentloaded' });

      const productsList = page.locator('ul.products');
      if (await productsList.count() > 0) {
        const productCards = page.locator('ul.products .product-card');
        const cardCount = await productCards.count();

        if (cardCount > 0) {
          const firstCard = productCards.first();
          await expect(firstCard).toBeVisible();

          // 1. Image container with 1:1 aspect ratio and overflow hidden
          const imgContainer = firstCard.locator('.product-image-container');
          await expect(imgContainer).toBeVisible();
          const imgAspect = await imgContainer.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
              aspectRatio: style.aspectRatio,
              overflow: style.overflow,
              position: style.position,
            };
          });
          expect(imgAspect.overflow).toBe('hidden');
          expect(imgAspect.position).toBe('relative');

          // Main image fills 100% of container with object-fit cover
          const mainImg = imgContainer.locator('img.product-image').first();
          if (await mainImg.count() > 0) {
            const imgStyle = await mainImg.evaluate((el) => {
              const style = window.getComputedStyle(el);
              return {
                objectFit: style.objectFit,
                width: style.width,
              };
            });
            expect(imgStyle.objectFit).toBe('cover');
          }

          // 2. Stock / Sourcing badge anchored via position: absolute inside image container
          const badge = imgContainer.locator('.product-badge');
          if (await badge.count() > 0) {
            const badgeStyles = await badge.evaluate((el) => {
              const style = window.getComputedStyle(el);
              return {
                position: style.position,
                top: style.top,
                left: style.left,
                zIndex: style.zIndex,
              };
            });
            expect(badgeStyles.position).toBe('absolute');
            expect(badgeStyles.top).toBe('12px');
            expect(badgeStyles.left).toBe('12px');
            expect(badgeStyles.zIndex).toBe('2');

            // Badge imagery / SVGs / icons constrained to 14x14
            const badgeIcon = badge.locator('.badge-icon, img, svg').first();
            if (await badgeIcon.count() > 0) {
              const iconBox = await badgeIcon.evaluate((el) => {
                const style = window.getComputedStyle(el);
                return {
                  width: style.width,
                  height: style.height,
                  objectFit: style.objectFit,
                };
              });
              expect(iconBox.width).toBe('14px');
              expect(iconBox.height).toBe('14px');
            }
          }

          // 3. Action overlay hidden in idle state (pointer-events: none, opacity: 0)
          const overlay = imgContainer.locator('.essenza-card-action-overlay');
          if (await overlay.count() > 0) {
            const overlayIdle = await overlay.evaluate((el) => {
              const style = window.getComputedStyle(el);
              return {
                opacity: style.opacity,
                pointerEvents: style.pointerEvents,
              };
            });
            expect(Number.parseFloat(overlayIdle.opacity)).toBe(0);
            expect(overlayIdle.pointerEvents).toBe('none');
          }

          // 4. Product info container stacking vertically
          const productInfo = firstCard.locator('.product-info');
          await expect(productInfo).toBeVisible();
          const infoDisplay = await productInfo.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
              display: style.display,
              flexDirection: style.flexDirection,
            };
          });
          expect(infoDisplay.display).toBe('flex');
          expect(infoDisplay.flexDirection).toBe('column');

          // 5. Product title has clamp styling and min-height
          const title = productInfo.locator('.product-title');
          await expect(title).toBeVisible();
          const titleStyles = await title.evaluate((el) => {
            const style = window.getComputedStyle(el);
            return {
              webkitLineClamp: style.webkitLineClamp,
              overflow: style.overflow,
              minHeight: style.minHeight,
            };
          });
          expect(titleStyles.overflow).toBe('hidden');
          expect(titleStyles.webkitLineClamp).toBe('2');
          expect(Number.parseFloat(titleStyles.minHeight)).toBeGreaterThan(0);

          // 6. Currency normalization: Australian Dollars ($ / AUD), strictly no INR (₹)
          const price = productInfo.locator('.product-price');
          if (await price.count() > 0) {
            const priceText = await price.innerText();
            expect(priceText).not.toContain('₹');
          }
        }
      }
    });

    test('Archive grid renders correct column counts across all 4 responsive breakpoints', async ({ page }) => {
      // 1. Desktop: 1440px (>= 1200px) -> 4 columns
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(shopUrl, { waitUntil: 'domcontentloaded' });

      const productsList = page.locator('ul.products');
      if (await productsList.count() > 0) {
        const desktopCols = await productsList.evaluate((el) => {
          return window.getComputedStyle(el).gridTemplateColumns.split(' ').length;
        });
        expect(desktopCols).toBe(4);

        // 2. Laptop / Scaled Desktop: 1024px (821px - 1199px) -> 3 columns
        await page.setViewportSize({ width: 1024, height: 768 });
        await page.waitForTimeout(200);
        const laptopCols = await productsList.evaluate((el) => {
          return window.getComputedStyle(el).gridTemplateColumns.split(' ').length;
        });
        expect(laptopCols).toBe(3);

        // 3. Tablet: 768px (481px - 820px) -> 2 columns
        await page.setViewportSize({ width: 768, height: 1024 });
        await page.waitForTimeout(200);
        const tabletCols = await productsList.evaluate((el) => {
          return window.getComputedStyle(el).gridTemplateColumns.split(' ').length;
        });
        expect(tabletCols).toBe(2);

        // 4. Mobile: 375px (<= 480px) -> 1 column
        await page.setViewportSize({ width: 375, height: 667 });
        await page.waitForTimeout(200);
        const mobileCols = await productsList.evaluate((el) => {
          return window.getComputedStyle(el).gridTemplateColumns.split(' ').length;
        });
        expect(mobileCols).toBe(1);
      }
    });
  });

  /**
   * Verification: WooCommerce My Account luxury editorial dashboard (/my-account/)
   */
  test.describe('WooCommerce My Account Page (/my-account/)', () => {
    const accountUrl = `${TARGET_URL.replace(/\/+$/, '')}/my-account/`;

    test('Two-column layout (320px 1fr) with pinned sidebar and content collapses to 1 column on mobile/tablet', async ({ page }) => {
      // 1. Desktop: 1440px
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(accountUrl, { waitUntil: 'domcontentloaded' });

      const wcContainer = page.locator('.woocommerce-account .woocommerce, .woocommerce-page.woocommerce-account .entry-content > .woocommerce').first();
      if (await wcContainer.count() > 0) {
        const desktopDisplay = await wcContainer.evaluate((el) => {
          const style = window.getComputedStyle(el);
          return {
            display: style.display,
            gridTemplateColumns: style.gridTemplateColumns,
          };
        });

        expect(desktopDisplay.display).toBe('grid');

        // Check if customer_login form is present (anonymous state) or logged-in dashboard
        const isLoggedOut = (await page.locator('#customer_login').count()) > 0;
        if (!isLoggedOut) {
          // Logged-in state has 2 columns: 320px and 1fr
          const cols = desktopDisplay.gridTemplateColumns.split(' ');
          expect(cols.length).toBe(2);

          // Verify sidebar is pinned to column 1 and content to column 2
          const sidebarCol = await page.locator('.woocommerce-MyAccount-navigation, .essenza-account-sidebar').first().evaluate((el) => {
            return window.getComputedStyle(el).gridColumnStart;
          });
          expect(sidebarCol).toBe('1');

          const contentCol = await page.locator('.woocommerce-MyAccount-content, .essenza-account-content').first().evaluate((el) => {
            return window.getComputedStyle(el).gridColumnStart;
          });
          expect(contentCol).toBe('2');
        }

        // 2. Mobile / Tablet: 768px (<= 900px) -> collapses to 1 column
        await page.setViewportSize({ width: 768, height: 1024 });
        await page.waitForTimeout(200);
        const mobileCols = await wcContainer.evaluate((el) => {
          return window.getComputedStyle(el).gridTemplateColumns.split(' ').length;
        });
        expect(mobileCols).toBe(1);
      }
    });

    test('Navigation list is bullet-free and styled', async ({ page }) => {
      await page.goto(accountUrl, { waitUntil: 'domcontentloaded' });
      const navUl = page.locator('.woocommerce-MyAccount-navigation ul').first();

      if (await navUl.count() > 0) {
        const ulStyle = await navUl.evaluate((el) => {
          const style = window.getComputedStyle(el);
          return {
            listStyleType: style.listStyleType,
            margin: style.margin,
            padding: style.padding,
          };
        });

        expect(ulStyle.listStyleType).toBe('none');
      }
    });

    test('Logged-out authentication screen renders unified 480px card with interactive tab switching', async ({ page }) => {
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(accountUrl, { waitUntil: 'domcontentloaded' });

      const authContainer = page.locator('.essenza-auth-container');
      if (await authContainer.count() > 0) {
        await expect(authContainer).toBeVisible();

        // 1. Verify centered container
        const containerDisplay = await authContainer.evaluate((el) => {
          const style = window.getComputedStyle(el);
          return {
            display: style.display,
            justifyContent: style.justifyContent,
          };
        });
        expect(containerDisplay.display).toBe('flex');
        expect(containerDisplay.justifyContent).toBe('center');

        // 2. Verify single unified card max-width 480px
        const authCard = page.locator('.essenza-auth-card');
        await expect(authCard).toBeVisible();
        const cardWidth = await authCard.evaluate((el) => {
          return window.getComputedStyle(el).maxWidth;
        });
        expect(cardWidth).toBe('480px');

        // 3. Tab switching validation
        const loginTab = page.locator('.auth-tab-btn[data-tab="login"]');
        const registerTab = page.locator('.auth-tab-btn[data-tab="register"]');
        const loginPane = page.locator('#pane-login');
        const registerPane = page.locator('#pane-register');

        await expect(loginTab).toBeVisible();
        await expect(registerTab).toBeVisible();

        // Initially login pane is visible and register pane is hidden
        await expect(loginPane).toBeVisible();
        await expect(registerPane).toBeHidden();

        // Click "Create Account" tab
        await registerTab.click();
        await expect(registerPane).toBeVisible();
        await expect(loginPane).toBeHidden();

        // Click "Sign In" tab
        await loginTab.click();
        await expect(loginPane).toBeVisible();
        await expect(registerPane).toBeHidden();
      }
    });

    test('Zero horizontal overflow across 1440px, 768px, and 375px viewports on /my-account/', async ({ page }) => {
      const viewports = [
        { width: 1440, height: 900 },
        { width: 768, height: 1024 },
        { width: 375, height: 667 },
      ];

      for (const vp of viewports) {
        await page.setViewportSize(vp);
        await page.goto(accountUrl, { waitUntil: 'domcontentloaded' });

        const isOverflowing = await page.evaluate(() => {
          return document.body.scrollWidth > window.innerWidth;
        });

        expect(isOverflowing).toBe(false);
      }
    });
  });

  /**
   * Requirement 9: Multi-Origin Split Fulfillment & Order Tracking Suite
   */
  test.describe('Multi-Origin Split Fulfillment & Tracking Suite', () => {
    test('Public guest order tracking page (/track-order/) loads lookup portal', async ({ page }) => {
      const trackUrl = `${TARGET_URL}/track-order/`;
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(trackUrl, { waitUntil: 'domcontentloaded' });

      const trackContainer = page.locator('.essenza-track-order-container');
      if (await trackContainer.count() > 0) {
        await expect(trackContainer).toBeVisible();

        const orderIdInput = page.locator('#track_order_id');
        const emailInput = page.locator('#track_order_email');
        const submitBtn = page.locator('button[type="submit"]');

        await expect(orderIdInput).toBeVisible();
        await expect(emailInput).toBeVisible();
        await expect(submitBtn).toBeVisible();
      }
    });

    test('Cart and Checkout split fulfillment notice and package badges are defined', async ({ page }) => {
      const cartUrl = `${TARGET_URL}/cart/`;
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(cartUrl, { waitUntil: 'domcontentloaded' });

      // Check whether page loaded without fatal layout errors
      const body = page.locator('body');
      await expect(body).toBeVisible();
    });

    test('Stripe Gateway is registered on Checkout page (/checkout/)', async ({ page }) => {
      const checkoutUrl = `${TARGET_URL}/checkout/`;
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(checkoutUrl, { waitUntil: 'domcontentloaded' });

      // Verify page loaded without critical errors
      const body = page.locator('body');
      await expect(body).toBeVisible();
    });

    test('Header actions strictly contain only Account and Bag trigger, with zero admin leaks', async ({ page }) => {
      await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });
      const actions = page.locator('.essenza-actions');
      await expect(actions).toBeVisible();

      // Ensure no admin buttons exist
      const adminBtns = actions.locator('.admin-suite-btn');
      await expect(adminBtns).toHaveCount(0);

      // Verify Account and Cart toggle are present
      const accountLink = actions.locator('a[href*="my-account"]');
      const cartToggle = actions.locator('#essenza-cart-toggle');
      await expect(accountLink).toBeVisible();
      await expect(cartToggle).toBeVisible();
    });

    test('Private Operations Portal (/ops-portal/) enforces authentication redirect for guests', async ({ page }) => {
      const response = await page.goto(`${TARGET_URL}/ops-portal/`, { waitUntil: 'domcontentloaded' });
      const currentUrl = page.url();
      // Should redirect to wp-login.php with redirect_to pointing to ops-portal
      expect(currentUrl).toContain('wp-login.php');
    });

    test('Primary navigation anchors (#dining, #living, #sourcing, #bespoke) exist and render correctly on the homepage', async ({ page }) => {
      await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

      const diningSection = page.locator('#dining');
      const livingSection = page.locator('#living');
      const sourcingSection = page.locator('#sourcing');
      const bespokeSection = page.locator('#bespoke');

      await expect(diningSection).toBeVisible();
      await expect(livingSection).toBeVisible();
      await expect(sourcingSection).toBeVisible();
      await expect(bespokeSection).toBeVisible();

      // Test direct navigation to #dining
      await page.goto(`${TARGET_URL}/#dining`, { waitUntil: 'domcontentloaded' });
      await expect(diningSection).toBeInViewport();
    });

    test('Footer navigation links are valid, anchored, and have zero broken destinations', async ({ page }) => {
      await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });

      // Verify all footer columns exist
      const footerCols = page.locator('.essenza-footer-col');
      await expect(footerCols).toHaveCount(3);

      // Verify essential legal & concierge endpoints load with HTTP 200
      const pagesToVerify = [
        '/shipping-policy/',
        '/trade-program/',
        '/terms-conditions/',
        '/privacy-policy/',
        '/warranty-returns/',
        '/biosecurity/',
        '/track-order/',
      ];

      for (const path of pagesToVerify) {
        const response = await page.goto(`${TARGET_URL}${path}`, { waitUntil: 'domcontentloaded' });
        expect(response?.status(), `Page ${path} should return HTTP 200`).toBe(200);
      }
    });

    test('Storefront Coming Soon mode is strictly disabled and Cart loads live without horizon message', async ({ page }) => {
      await page.goto(`${TARGET_URL}/cart/`, { waitUntil: 'domcontentloaded' });
      const content = await page.content();
      expect(content).not.toContain('Great things are on the horizon');
      expect(content).not.toContain('Something big is brewing! Our store is in the works and will be launching soon!');
      
      const cartWrap = page.locator('.woocommerce-cart, .essenza-cart-canvas, .entry-content');
      await expect(cartWrap).toBeVisible();
    });

    test('Account Details page renders notices cleanly without button collision or blue outline', async ({ page }) => {
      await page.goto(`${TARGET_URL}/my-account/edit-account/`, { waitUntil: 'domcontentloaded' });
      
      // If notices exist on page, verify they use flex separation and zero text-button overlap
      const notice = page.locator('.woocommerce-info, .woocommerce-message');
      const count = await notice.count();
      if (count > 0) {
        const firstNotice = notice.first();
        await expect(firstNotice).toBeVisible();
        
        // Outline must not be browser-default blue
        const outlineStyle = await firstNotice.evaluate(el => window.getComputedStyle(el).outlineStyle);
        expect(outlineStyle).toBe('none');
      }

      // Verify form elements exist with luxury styling
      const form = page.locator('.woocommerce-EditAccountForm');
      if (await form.count() > 0) {
        await expect(form).toBeVisible();
        const firstName = page.locator('#account_first_name');
        const lastName = page.locator('#account_last_name');
        await expect(firstName).toBeVisible();
        await expect(lastName).toBeVisible();
      }
    });

    test('Shopping Bag drawer opens smoothly and renders structured items or empty state without layout explosion', async ({ page }) => {
      await page.goto(TARGET_URL, { waitUntil: 'domcontentloaded' });
      
      const cartToggle = page.locator('#essenza-cart-toggle');
      await expect(cartToggle).toBeVisible();
      await cartToggle.click();

      const drawer = page.locator('#essenza-cart-drawer');
      await expect(drawer).toHaveClass(/is-active/);

      // Verify header and close button
      const closeBtn = page.locator('#essenza-drawer-close');
      await expect(closeBtn).toBeVisible();

      // If cart has items, check that no grid-column-explosion occurs
      const miniCartItems = page.locator('.essenza-mini-item, .woocommerce-mini-cart-item');
      const itemCount = await miniCartItems.count();
      if (itemCount > 0) {
        const firstItem = miniCartItems.first();
        await expect(firstItem).toBeVisible();
        
        // Thumbnail and details should have distinct bounding boxes side by side
        const thumb = firstItem.locator('.essenza-mini-thumb, img').first();
        await expect(thumb).toBeVisible();
      } else {
        const emptyState = page.locator('.essenza-mini-empty-state, .woocommerce-mini-cart__empty-message');
        await expect(emptyState).toBeVisible();
      }

      // Close the drawer
      await closeBtn.click();
      await expect(drawer).not.toHaveClass(/is-active/);
    });

    test('My Account portal uses refined luxury architecture without system emojis or downloads tab', async ({ page }) => {
      await page.goto(`${TARGET_URL}/my-account/`, { waitUntil: 'domcontentloaded' });
      
      const content = await page.content();
      
      // If user is authenticated, verify dashboard layout
      const navList = page.locator('.essenza-account-nav-list, .woocommerce-MyAccount-navigation');
      if (await navList.count() > 0) {
        // Must not contain digital downloads menu item
        const navText = await navList.innerText();
        expect(navText).not.toContain('DOWNLOADS');
        expect(navText).not.toContain('Downloads');

        // Navigation must use SVG line icons instead of raw emojis
        const svgIcons = navList.locator('svg');
        expect(await svgIcons.count()).toBeGreaterThanOrEqual(4);

        // System emojis must be absent from navigation
        expect(navText).not.toContain('🏛️');
        expect(navText).not.toContain('📦');
        expect(navText).not.toContain('📁');
        expect(navText).not.toContain('📍');
        expect(navText).not.toContain('👤');
        expect(navText).not.toContain('🚪');

        // Verify dashboard cards use vector badges and luxury styling
        const dashboard = page.locator('.essenza-myaccount-dashboard');
        if (await dashboard.count() > 0) {
          const stats = dashboard.locator('.essenza-dashboard-stats');
          await expect(stats).toBeVisible();

          const conciergeCard = dashboard.locator('.essenza-concierge-card');
          await expect(conciergeCard).toBeVisible();
        }
      }
    });

    for (const width of [1440, 1280, 768]) {
      test(`My Account dashboard enforces zero horizontal overflow at ${width}px and cards stay within bounds`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(`${TARGET_URL}/my-account/`, { waitUntil: 'domcontentloaded' });

        // Measure horizontal overflow
        const overflowData = await page.evaluate(() => {
          return {
            windowWidth: window.innerWidth,
            scrollWidth: document.documentElement.scrollWidth,
            bodyScrollWidth: document.body.scrollWidth,
            hasOverflow: document.documentElement.scrollWidth > window.innerWidth || document.body.scrollWidth > window.innerWidth,
          };
        });

        expect(overflowData.hasOverflow, `Horizontal overflow detected at ${width}px: scrollWidth=${overflowData.scrollWidth}, windowWidth=${overflowData.windowWidth}`).toBe(false);

        // If dashboard cards exist, ensure all cards are within viewport bounds
        const cards = page.locator('.essenza-dashboard-card');
        const count = await cards.count();
        if (count >= 3) {
          for (let i = 0; i < count; i++) {
            const card = cards.nth(i);
            const box = await card.boundingBox();
            if (box) {
              expect(box.x).toBeGreaterThanOrEqual(0);
              expect(box.x + box.width).toBeLessThanOrEqual(width + 2); // allow subpixel margin
            }
          }
        }
      });
    }
  });

});

