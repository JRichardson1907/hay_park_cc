import { chromium } from 'playwright';
import { readFile, rename, writeFile } from 'node:fs/promises';
import { club, parseDraw } from './draw.mjs';

const output = new URL('../data/fixtures.json', import.meta.url);
const temporary = new URL('./fixtures-' + process.pid + '.tmp', output);
const browser = await chromium.launch({ channel: process.env.CHROME_CHANNEL || 'chrome' });

async function visit(context, url, ready) {
    for (let attempt = 1; attempt <= 2; attempt++) {
        const page = await context.newPage();
        try {
            const response = await page.goto(url, { waitUntil: 'commit' });
            if (!response.ok()) throw new Error('PlayCricket returned ' + response.status());
            await ready(page);
            return page;
        } catch (error) {
            console.error(url, error.message, await page.title().catch(() => ''));
            await page.close();
            if (attempt === 2 || error.name !== 'TimeoutError') throw error;
        }
    }
}

try {
    const context = await browser.newContext({ locale: 'en-AU', timezoneId: 'Australia/Perth' });
    const page = await visit(context, club, async tab => {
        await tab.getByText('Teams', { exact: true }).first().click();
        await tab.locator('a[href*="teamId="]').first().waitFor();
    });
    const teams = page.locator('a[href*="teamId="]');
    const listing = await page.locator('body').innerText();
    const season = listing.match(/\nSeason\n([^\n]+)/)?.[1];
    const competition = 'Bunbury & Districts Cricket Association';
    if (!season || !listing.includes(competition)) throw new Error('Unexpected club listing');

    const urls = await teams.evaluateAll(items => [...new Set(items.map(item => item.href))]);
    const matches = [];
    for (const url of urls) {
        if (!url.startsWith('https://play.cricket.com.au/grade/')) throw new Error('Unexpected grade URL');
        const grade = await visit(context, url, tab => tab.locator('a[href*="/match/"]')
            .filter({ hasText: 'Hay Park' }).first().waitFor());
        const draw = await grade.evaluate(() => ({
            body: document.body.innerText,
            url: location.href,
            links: [...document.links].map(a => [a.innerText, a.href]),
        }));
        await grade.close();
        const rows = parseDraw(draw);
        console.log(rows[0].grade, rows.length);
        matches.push(...rows);
    }

    const previous = await readFile(output, 'utf8').catch(error => {
        if (error.code !== 'ENOENT') throw error;
    });
    const old = previous && JSON.parse(previous);
    if (!matches.length || new Set(matches.map(m => m.url)).size !== matches.length
        || (old?.season === season && old.matches.some(m => !matches.some(n => n.team === m.team)))) {
        throw new Error('Incomplete or duplicate draw. Previous fixtures retained.');
    }

    const snapshot = { updated: new Date().toISOString(), competition, season, matches };
    await writeFile(temporary, JSON.stringify(snapshot, null, 2) + '\n');
    await rename(temporary, output);
    console.log('Saved', matches.length, 'matches for', season);
} finally {
    await browser.close();
}
