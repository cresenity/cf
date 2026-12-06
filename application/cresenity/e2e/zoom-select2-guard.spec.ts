import { test, expect, Page } from '@playwright/test';

function collectErrors(page: Page) {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(String(e.message)));
    page.on('console', (m) => {
        if (m.type() === 'error') {
            errors.push(m.text());
        }
    });

    return errors;
}

async function openGallery(page: Page) {
    await page.goto('/demo/elements/gallery', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2500);
    await page.locator('.cres-gallery-item, [data-cres-gallery-item], .cres-gallery a').first().click({ force: true });
    await expect(page.locator('.cres-gallery-outer').first()).toHaveCount(1);
}

async function dragOnCurrentSlide(page: Page) {
    const slide = page.locator('.cres-gallery-outer .cres-gallery-current').first();
    const box = await slide.boundingBox();
    expect(box).not.toBeNull();
    const cx = box!.x + box!.width / 2;
    const cy = box!.y + box!.height / 2;
    await page.mouse.move(cx, cy);
    await page.mouse.down();
    await page.mouse.move(cx + 40, cy + 30, { steps: 4 });
    await page.mouse.up();
}

// containerRect baru diisi setZoomEssentials() di dalam setTimeout enableZoom, jadi
// mousedown yang mendahului timeout itu membaca containerRect.height dari undefined.
test('drag tepat setelah gallery dibuka, sebelum zoom siap, tidak melempar', async ({ page }) => {
    const errors = collectErrors(page);
    await openGallery(page);
    for (let i = 0; i < 4; i++) {
        await dragOnCurrentSlide(page);
    }
    await page.waitForTimeout(800);

    const relevant = errors.filter((e) => /reading 'height'|reading 'width'|getBoundingClientRect|reading 'top'/.test(e));
    expect(relevant, 'error yang muncul:\n' + errors.join('\n')).toEqual([]);
});

// Slide yang .cres-gallery-image-nya belum ada di DOM: $image hasil .get() undefined.
test('drag di slide yang gambarnya belum ada di DOM tidak melempar', async ({ page }) => {
    const errors = collectErrors(page);
    await openGallery(page);
    await page.waitForTimeout(1500);

    await page.evaluate(() => {
        document.querySelectorAll('.cres-gallery-outer .cres-gallery-image').forEach((el) => el.remove());
    });

    for (let i = 0; i < 3; i++) {
        await dragOnCurrentSlide(page);
    }
    await page.waitForTimeout(800);

    const relevant = errors.filter((e) => /getBoundingClientRect|reading 'height'|reading 'width'|reading 'top'/.test(e));
    expect(relevant, 'error yang muncul:\n' + errors.join('\n')).toEqual([]);
});

test('panah atas di select2 saat hasil pencariannya kosong tidak melempar', async ({ page }) => {
    const errors = collectErrors(page);

    await page.goto('/demo/cresjs/alpine/select2', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2500);

    const select2 = page.locator('.select2-selection').first();
    await expect(select2).toHaveCount(1);
    await select2.click();
    await page.waitForTimeout(400);

    const search = page.locator('.select2-search__field, input.select2-search__field').first();
    await search.fill('zzzqqqxxx-tidak-ada-yang-cocok');
    await page.waitForTimeout(1200);

    // results:previous dengan $options kosong -> $options.eq(0) jQuery kosong -> offset() undefined
    for (let i = 0; i < 4; i++) {
        await search.press('ArrowUp');
        await page.waitForTimeout(150);
    }
    await page.waitForTimeout(400);

    const relevant = errors.filter((e) => /reading 'top'|offset/.test(e));
    expect(relevant, 'error yang muncul:\n' + errors.join('\n')).toEqual([]);
});
