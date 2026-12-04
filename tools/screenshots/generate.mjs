#!/usr/bin/env node
/**
 * Generates plugin screenshots and the repository OG image.
 *
 * Usage:
 *   npm run screenshots
 *   npm run screenshots -- --og-only
 *
 * Requires Playwright's Chromium build:
 *   npx playwright install chromium
 */

import { mkdir } from "node:fs/promises";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";
import { chromium } from "playwright";

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, "../..");
const screenshotsDir = join(root, "docs", "screenshots");
const ogFile = join(root, "docs", "og-image.png");

const ogOnly = process.argv.includes("--og-only");

const tabs = [
    { id: "general", file: "settings-general.png" },
    { id: "monitoring", file: "settings-monitoring.png" },
    { id: "freeze", file: "settings-freeze.png" },
];

async function load(page, file, query = "") {
    await page.goto(`${pathToFileURL(file).href}${query}`, { waitUntil: "load" });
    await page.evaluate(() => document.fonts.ready);
    await page.evaluate(async () => {
        await Promise.all(
            Array.from(document.images)
                .filter((image) => !image.complete)
                .map((image) => new Promise((done) => {
                    image.addEventListener("load", done, { once: true });
                    image.addEventListener("error", done, { once: true });
                }))
        );
    });
    await page.waitForTimeout(150);
}

async function main() {
    await mkdir(screenshotsDir, { recursive: true });

    let browser;
    try {
        browser = await chromium.launch();
    } catch (error) {
        console.error("Could not launch Chromium. Run: npx playwright install chromium");
        throw error;
    }

    try {
        if (!ogOnly) {
            const page = await browser.newPage({
                viewport: { width: 1440, height: 820 },
                deviceScaleFactor: 2,
            });

            for (const tab of tabs) {
                await load(page, join(__dirname, "admin-mock.html"), `?tab=${tab.id}`);
                const output = join(screenshotsDir, tab.file);
                await page.screenshot({ path: output });
                console.log(`screenshot  ${output}`);
            }

            await page.close();
        }

        const ogPage = await browser.newPage({
            viewport: { width: 1280, height: 640 },
            deviceScaleFactor: 1.5,
        });
        await load(ogPage, join(__dirname, "og.html"));
        await ogPage.screenshot({ path: ogFile });
        console.log(`og image    ${ogFile}`);
        await ogPage.close();
    } finally {
        await browser.close();
    }
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
