import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
await mkdir('dist', {recursive:true});
const browser = await chromium.launch({
    executablePath: process.env.BROWSER_BIN || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    headless: true,
    args: ['--no-first-run','--disable-gpu'],
});
const origin = 'http://127.0.0.1:8045';
const errors = [];
async function watch(page) {
    page.on('console', (message) => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('response', (response) => { if (response.url().startsWith(origin) && response.status() >= 400) errors.push(response.status()+' '+response.url()); });
}
try {
    const desktop = await browser.newPage({viewport:{width:1440,height:1050}});
    await watch(desktop);
    await desktop.goto(origin, {waitUntil:'networkidle'});
    assert.equal(await desktop.locator('.hero h1').evaluate(el => getComputedStyle(el).color),'rgb(255, 255, 255)');
    await desktop.screenshot({path:'dist/desktop-qa.png',fullPage:true});
    assert.equal(await desktop.getByRole('heading',{name:'Better tech. Better support.'}).isVisible(),true);
    const bounds = await desktop.locator('.store-showcase').boundingBox();
    assert(bounds.width > 1100);
    assert((await desktop.locator('.category-art img').count()) >= 6);
    const input = desktop.getByRole('searchbox',{name:'Search products'});
    await input.fill('laptop');
    await desktop.locator('[data-suggestions] a').first().waitFor();
    await input.press('ArrowDown');
    await desktop.keyboard.press('Enter');
    await desktop.waitForURL('**/shop/*');
    await desktop.getByRole('button',{name:'Add to cart'}).click();
    await desktop.getByRole('link',{name:'Cart with 1 items'}).click();
    await desktop.getByRole('link',{name:'Go to checkout'}).click();
    await desktop.getByRole('textbox',{name:'Full name'}).fill('Browser QA');
    await desktop.locator('main input[name=email]').fill('browser@example.test');
    await desktop.getByRole('textbox',{name:'Phone number'}).fill('+27123456789');
    await desktop.getByLabel('Fulfilment method').selectOption({label:'Collection by arrangement'});
    await desktop.getByLabel('Payment method').selectOption('cod');
    await desktop.getByRole('button',{name:'Review order'}).click();
    await desktop.getByRole('heading',{name:'Review your order'}).waitFor();
    assert.equal(await desktop.getByRole('button',{name:'Place order'}).isVisible(),true);

    const mobile = await browser.newPage({viewport:{width:390,height:844},isMobile:true,deviceScaleFactor:1,hasTouch:true});
    await watch(mobile);
    await mobile.goto(origin, {waitUntil:'networkidle'});
    for (const card of await mobile.locator('.product-card img').all()) {
        await card.scrollIntoViewIfNeeded();
        await card.evaluate(el => el.decode());
    }
    await mobile.evaluate(() => scrollTo(0,0));
    await mobile.screenshot({path:'dist/mobile-qa.png',fullPage:true});
    assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth),true);
    await mobile.getByRole('button',{name:'Navigation'}).click();
    assert.equal(await mobile.getByRole('navigation',{name:'Main navigation'}).isVisible(),true);
    await mobile.getByRole('navigation',{name:'Main navigation'}).getByRole('link',{name:'IT Services'}).click();
    await mobile.getByRole('article').filter({hasText:'On-site technician visit'}).getByRole('link').click();
    await mobile.getByRole('heading',{name:'Book IT support'}).waitFor();
    assert.equal(await mobile.getByLabel('Assistance mode').inputValue(),'onsite');
    assert.equal(await mobile.getByLabel('Service address').isVisible(),true);
    assert.equal(await mobile.getByText('On-site fee applies to this request').isVisible(),true);
    await mobile.getByLabel('Service',{exact:true}).selectOption({label:'Remote IT support'});
    assert.equal(await mobile.getByLabel('Assistance mode').inputValue(),'remote');
    assert.equal(await mobile.getByLabel('Service address').isVisible(),false);
    assert.deepEqual(errors, []);
    console.log('Edge desktop and mobile smoke checks passed.');
} finally { await browser.close(); }
