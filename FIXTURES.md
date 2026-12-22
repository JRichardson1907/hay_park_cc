# Updating Hay Park fixtures and results

The homepage reads `data/fixtures.json`. Deploy this file with the Symfony code. The web server needs read access only, and page visits make no requests to PlayCricket for match data.

## Manual refresh

Run from the project root on a machine with Node.js 22 LTS or newer and Google Chrome. Install the locked dependencies once after checkout or after the lockfile changes.

```sh
npm ci
npm run fixtures:refresh
```

For a machine without Google Chrome, install Playwright Chromium and select it for the refresh.

```sh
npx playwright install chromium
CHROME_CHANNEL=chromium npm run fixtures:refresh
```

Check the printed match counts against the [Hay Park teams](https://play.cricket.com.au/club/hay-park-cricket-club/807123ea-86d8-eb11-a7ad-2818780da0cc?tab=teams), particularly when the default season changes. Review the updated file with `git diff -- data/fixtures.json` and include it in the next deployment. Alternatively, run the refresh in the deployed project with write access to the data directory and preserve that file across releases.

## What the import covers

The command opens the public Teams tab and reads the visible match links for each team in the default season. It uses Perth time and stores scores, venues and official match URLs. Byes have no match card. The website shows the last successful refresh time. Updates are manual, including results after play.

This importer depends on PlayCricket's public page layout. If a page times out, the importer retries once. If the draw cannot be parsed, a team disappears in the same season, or duplicate matches appear, it exits with an error before replacing the snapshot. Check the public listing and the failing grade before retrying. If the layout changes, update `scripts/draw.mjs` and run `npm test` and `php bin/phpunit`.
