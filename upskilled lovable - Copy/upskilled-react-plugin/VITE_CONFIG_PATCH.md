# Required Vite Config Change for WordPress

The default `vite.static.config.ts` builds assets with absolute paths (`/assets/...`).
Inside WordPress, assets live at a non-root URL like:

```
/wp-content/plugins/upskilled-react-plugin/build/assets/
```

To make all asset references (images, fonts, etc.) work correctly after copying
the build output into the plugin, you must set `base: './'` in the config.

## Apply This Change

Open `upskilledaidesign/vite.static.config.ts` and update it to:

```typescript
import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";
import tsconfigPaths from "vite-tsconfig-paths";

export default defineConfig({
  plugins: [react(), tailwindcss(), tsconfigPaths()],
  base: "./",   // ← Add this line. Makes all asset URLs relative.
  build: {
    outDir: "dist/static",
    emptyOutDir: true,
  },
});
```

Then rebuild:

```bash
cd upskilledaidesign
npx vite build --config vite.static.config.ts
```

Copy the new `dist/static/assets/*` files to `upskilled-react-plugin/build/assets/`.

## Why This Matters

Without `base: './'`:
- Vite outputs `<script src="/assets/index-[hash].js">` in `index.html`
- Images referenced in CSS/JS use `/assets/image.jpg`
- These paths resolve from the domain root — they 404 inside WordPress

With `base: './'`:
- Vite outputs `<script src="./assets/index-[hash].js">` in `index.html`
- Images in CSS/JS use `./assets/image.jpg`  (relative to the JS/CSS file location)
- Everything resolves correctly regardless of where the plugin is installed

## Note on the Current Build

The assets already copied into `build/assets/` were built WITHOUT `base: './'`.
The PHP plugin loads them via `wp_enqueue_script` / `wp_enqueue_style` using their
full WordPress URL, so the JS and CSS files themselves load fine.

However, the image `ai-features-hero-BMmrd6EB.jpg` referenced *inside* the CSS
will use `/assets/...` paths and may 404.

**Apply the config change and rebuild before deploying to production.**
