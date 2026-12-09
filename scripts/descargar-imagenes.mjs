/**
 * Descarga a public/img/wp/ las imágenes del sitio WordPress anterior (maxop.cl/wp-content/uploads)
 * que usa el contenido de respaldo, para que el sitio no dependa del WordPress viejo.
 *
 * Uso (una vez, ANTES de reemplazar el sitio viejo):  npm run imagenes
 */
import { mkdir, readFile, readdir, writeFile, access } from 'node:fs/promises';
import path from 'node:path';

const ORIGEN = 'https://maxop.cl/wp-content/uploads/';
const DESTINO = 'public/img/wp/';
const extras = ['2024/03/title-nosotros.jpg', '2025/07/instalacion-electrica-para-su-proyecto.jpg', '2025/07/slider-2.jpg'];

const archivos = new Set(extras);
for (const f of await readdir('src/data')) {
  const txt = await readFile(path.join('src/data', f), 'utf8');
  for (const m of txt.matchAll(/up\('([^']+)'\)|up\(`2025\/07\/\$\{f\}`\)|\/img\/wp\/([\w./-]+\.(?:jpe?g|png|webp))/g)) if (m[1] || m[2]) archivos.add(m[1] || m[2]);
  for (const m of txt.matchAll(/logo\('([^']+)'/g)) archivos.add(`2025/07/${m[1]}`);
}

let ok = 0;
for (const rel of archivos) {
  const dest = path.join(DESTINO, rel);
  try { await access(dest); ok++; continue; } catch {}
  const res = await fetch(ORIGEN + rel);
  if (!res.ok) { console.warn(`✗ ${rel} (${res.status})`); continue; }
  await mkdir(path.dirname(dest), { recursive: true });
  await writeFile(dest, Buffer.from(await res.arrayBuffer()));
  console.log(`✓ ${rel}`);
  ok++;
}
console.log(`\n${ok}/${archivos.size} imágenes en ${DESTINO}`);

// Imágenes externas con licencia libre (Flickr CC), definidas en src/data/fallback.ts → externas
const fb = await readFile('src/data/fallback.ts', 'utf8');
for (const m of fb.matchAll(/'(\/img\/[\w./-]+)':\s*'(https:[^']+)'/g)) {
  const dest = path.join('public', m[1]);
  try { await access(dest); continue; } catch {}
  const res = await fetch(m[2]);
  if (!res.ok) { console.warn(`✗ ${m[1]} (${res.status})`); continue; }
  await mkdir(path.dirname(dest), { recursive: true });
  await writeFile(dest, Buffer.from(await res.arrayBuffer()));
  console.log(`✓ ${m[1]}`);
}
