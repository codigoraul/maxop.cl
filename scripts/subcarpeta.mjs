/**
 * Publica el build dentro de una subcarpeta (p. ej. maxop.cl/prueba/).
 * Uso: SUBCARPETA=prueba node scripts/subcarpeta.mjs   (después de `npm run build`)
 * Antepone /prueba a todas las rutas internas de dist/ (enlaces, imágenes, CSS),
 * marca las páginas como noindex y deja un .htaccess propio para la subcarpeta.
 */
import { readdir, readFile, writeFile } from 'node:fs/promises';
import { join, extname } from 'node:path';

const sub = (process.env.SUBCARPETA ?? '').replace(/^\/+|\/+$/g, '');
if (!sub) process.exit(0);
const base = `/${sub}`;
const dist = new URL('../dist/', import.meta.url).pathname;

// Ruta interna = empieza con "/" pero no con "//" ni con la subcarpeta ya puesta.
const interna = `/(?!/|${sub}/)`;
const reglas = [
  [new RegExp(`(\\s(?:href|src|action|poster|data-[\\w-]+)=["'])${interna}`, 'g'), `$1${base}/`],
  [new RegExp(`(url\\(["']?)${interna}`, 'g'), `$1${base}/`],
  [new RegExp(`((?:srcset|imagesrcset)=["'][^"']*?)(^|[\\s,])${interna}`, 'g'), `$1$2${base}/`],
];

async function* archivos(dir) {
  for (const e of await readdir(dir, { withFileTypes: true })) {
    const p = join(dir, e.name);
    if (e.isDirectory()) yield* archivos(p);
    else yield p;
  }
}

let n = 0;
for await (const f of archivos(dist)) {
  const ext = extname(f);
  if (!['.html', '.css'].includes(ext)) continue;
  let s = await readFile(f, 'utf8');
  const antes = s;
  for (const [re, rep] of reglas) s = s.replace(re, rep);
  // srcset con varias rutas: repetir hasta que no queden internas sin prefijo
  for (let i = 0; i < 5; i++) s = s.replace(reglas[2][0], reglas[2][1]);
  if (ext === '.html' && !s.includes('name="robots"')) {
    s = s.replace('<head>', '<head><meta name="robots" content="noindex, nofollow">');
  }
  if (s !== antes) { await writeFile(f, s); n++; }
}

await writeFile(join(dist, '.htaccess'), `# Versión de prueba de maxop.cl en /${sub}/
Options -Indexes
DirectoryIndex index.html
ErrorDocument 404 ${base}/404.html
Header set X-Robots-Tag "noindex, nofollow"
# Que el navegador no muestre páginas viejas después de publicar
<FilesMatch "\\.html$">
  Header set Cache-Control "no-cache, must-revalidate"
</FilesMatch>
`);
console.log(`[subcarpeta] ${n} archivos ajustados para ${base}/`);
