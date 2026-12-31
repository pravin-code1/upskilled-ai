# Upskilled AI Landing Page — WordPress Plugin

Embeds the Upskilled.AI React landing page into any WordPress page via the shortcode `[upskilled_landing]`.

---

## Plugin Structure

```
upskilled-react-plugin/
├── upskilled-react-plugin.php   ← Main plugin file
├── build/
│   └── assets/
│       ├── index-[hash].js      ← React JS bundle (Vite output)
│       ├── index-[hash].css     ← React CSS bundle (Vite output)
│       └── *.jpg / *.svg / …    ← Any other static assets
├── includes/
│   ├── class-asset-loader.php  ← Auto-detects hashed filenames
│   ├── class-shortcode.php     ← Registers [upskilled_landing]
│   └── class-blank-canvas.php ← Blank-canvas template override
└── templates/
    └── blank-canvas.php        ← Minimal HTML shell (no theme chrome)
```

---

## Installation

1. Upload the `upskilled-react-plugin` folder to `/wp-content/plugins/`.
2. Activate the plugin in **WordPress Admin → Plugins**.
3. Create or edit any WordPress page.
4. Add the shortcode `[upskilled_landing]` anywhere in the page content.
5. Publish the page and visit it — the full React landing page renders on a blank canvas.

---

## Updating After a New React Build

After running `npm run build` (or `npx vite build --config vite.static.config.ts`) in the React project:

1. Delete everything inside `build/assets/` in this plugin folder.
2. Copy the new files from `upskilledaidesign/dist/static/assets/` into `build/assets/`.
3. Done. No PHP edits required — the plugin auto-detects the new hashed filenames.

---

## How It Works

### Asset Auto-Detection (`class-asset-loader.php`)
Scans `build/assets/` at runtime and picks the first `.js` and `.css` file. This means hashed filenames from Vite (e.g. `index-1wJ2wJOa.js`) are resolved automatically — you never need to hardcode them.

### Shortcode (`class-shortcode.php`)
Registers `[upskilled_landing]`. When WordPress finds this shortcode in the current page's content, it:
- Enqueues Google Fonts (Space Grotesk, Inter, JetBrains Mono).
- Enqueues the CSS bundle.
- Enqueues the JS bundle **in the footer** with `type="module"` (required for Vite ES module output).
- Renders `<div id="root"></div>` as the React mount point.

Assets are only loaded on pages that contain the shortcode.

### Blank Canvas (`class-blank-canvas.php` + `templates/blank-canvas.php`)
When the current page uses `[upskilled_landing]`, the active theme's template is swapped for our minimal `blank-canvas.php`. This template:
- Outputs a clean `<!DOCTYPE html>` shell.
- Calls `wp_head()` and `wp_footer()` so WordPress/plugin scripts still work.
- Suppresses the WP admin bar (which adds a `32px` top margin).
- Applies CSS resets targeting common theme containers (`#page`, `.site`, `#main`, etc.).

The React app mounts into `#root` and takes over the entire viewport.

---

## React Build Notes

The static build uses `vite.static.config.ts` — a plain SPA mode without TanStack Start SSR.

**Build command:**
```bash
cd upskilledaidesign
npx vite build --config vite.static.config.ts
```

Output goes to `upskilledaidesign/dist/static/assets/`.

**No React Router** is used in the static build — `src/main.tsx` calls `ReactDOM.createRoot` directly. No `basename` configuration is needed.

---

## Shortcode Reference

| Shortcode | Description |
|---|---|
| `[upskilled_landing]` | Renders the full React landing page on a blank canvas. |

---

## Requirements

- WordPress 5.9+
- PHP 7.4+
- Any theme (theme styles are suppressed on the React page)
