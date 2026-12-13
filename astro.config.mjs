import { defineConfig } from 'astro/config';
import sitemap from '@astrojs/sitemap';
export default defineConfig({
  site: 'https://www.trafex.cl',
  trailingSlash: 'always',
  build: { format: 'directory' },
  integrations: [sitemap({ filter: (p) => !/\/(carro|checkout|cotizador|pedido-recibido|cotizacion-enviada|buscar|mensaje-enviado)\//.test(p) })],
});
