# Screenshot tools

Playwright-based generator for the plugin screenshots and the repository OG image.

- `admin-mock.html` — pixel-styled WordPress admin settings screen used as the screenshot source.
- `og.html` — 1280×640 social preview composition.
- `generate.mjs` — renders the pages and writes PNG files.

## Usage

```bash
npm install
npx playwright install chromium
npm run screenshots
```

Outputs:

| File | Size | Purpose |
|------|------|---------|
| `docs/screenshots/settings-general.png` | 1440×1000 | General settings tab |
| `docs/screenshots/settings-monitoring.png` | 1440×1000 | Update Monitoring tab |
| `docs/screenshots/settings-freeze.png` | 1440×1000 | Version Freeze tab |
| `docs/og-image.png` | 1280×640 | GitHub social preview / OG image |

Regenerate only the OG image after changing the general screenshot:

```bash
npm run og-image
```

Upload `docs/og-image.png` manually in **GitHub → Settings → General → Social preview**.
Screenshots use a 2× device pixel ratio.

The mock pages are standalone HTML, so they also open directly in a browser for quick edits.
