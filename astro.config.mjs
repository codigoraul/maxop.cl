// @ts-check
import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';

// Sitio estático: `npm run build` genera /dist, que se sube a public_html (cPanel).
export default defineConfig({
  site: 'https://maxop.cl',
  trailingSlash: 'always',
  build: { format: 'directory' },
  image: {
    // Permite optimizar imágenes que vienen del WordPress headless.
    domains: ['maxop.cl'],
  },
  integrations: [sitemap()],
});
