/**
 * Prepara el .htaccess de public_html para publicar el sitio Astro en la raíz (maxop.cl).
 * Uso: node scripts/htaccess-raiz.mjs <htaccess-actual> <htaccess-nuevo>
 * - Conserva lo que puso cPanel/el hosting (versión de PHP, redirecciones https, etc.),
 *   que también usa el WordPress de /admin.
 * - Quita los bloques del WordPress antiguo de la raíz (WordPress y LiteSpeed Cache),
 *   que de lo contrario seguirían mostrando el sitio viejo.
 * - Agrega (o reemplaza) el bloque "Maxop Astro".
 */
import { readFile, writeFile } from 'node:fs/promises';

const [entrada, salida] = process.argv.slice(2);
let actual = '';
try { actual = await readFile(entrada, 'utf8'); } catch { /* no existía */ }

const quitar = ['Maxop Astro', 'WordPress', 'LSCACHE', 'NON_LSCACHE', 'LiteSpeed'];
let limpio = actual;
for (const b of quitar) {
  const re = new RegExp(`# BEGIN ${b}\\b[\\s\\S]*?# END ${b}\\b[^\\n]*\\n?`, 'g');
  limpio = limpio.replace(re, '');
}

const bloque = `# BEGIN Maxop Astro
# Sitio estático (Astro). El WordPress del contenido está en /admin y tiene su propio .htaccess.
Options -Indexes
DirectoryIndex index.html index.php
ErrorDocument 404 /404.html
# La versión de prueba ya no se usa: todo /prueba/ redirige a la página equivalente del sitio.
RedirectMatch 301 ^/prueba(?:/(.*))?$ /$1
<IfModule mod_headers.c>
  <FilesMatch "\\.html$">
    Header set Cache-Control "no-cache, must-revalidate"
  </FilesMatch>
</IfModule>
# END Maxop Astro
`;

await writeFile(salida, `${bloque}\n${limpio.trim()}\n`);
console.log('--- .htaccess nuevo de public_html:\n' + `${bloque}\n${limpio.trim()}`);
