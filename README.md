# maxop.cl — Astro + WordPress headless

Sitio estático en Astro que lee contenido desde WordPress (`https://maxop.cl/admin`).

## Correr en local

```bash
npm install
npm run imagenes   # una vez: copia a public/img/wp/ las imágenes del sitio anterior
npm run dev        # http://localhost:4321
```

Si WordPress aún no tiene configurados los servicios o los datos de contacto, el sitio usa
el contenido de respaldo de `src/data/` y funciona igual.

## Publicar en cPanel

```bash
npm run build
```

Sube el **contenido** de `dist/` a `public_html/`. **No borres la carpeta `public_html/admin/`** (ahí vive WordPress).

Cada vez que el cliente cambie algo en WordPress hay que volver a hacer `npm run build` y subir `dist/`.

## Qué se administra desde WordPress

| Contenido | Dónde en WP |
|---|---|
| Servicios | Menú **Servicios** (plugin Maxop Headless) |
| Teléfono, email, dirección, horario, redes, WhatsApp, texto de portada | Menú **Datos de contacto** (plugin Maxop Headless) |
| Artículos | **Entradas** |

Fijo en el código: landings de energía solar por sector (`src/data/sectores.ts`), Net Billing, Nosotros y logos de clientes.

Ver `GUIA-WORDPRESS.md` para la configuración del WP.

## Publicación automática (GitHub Actions → cPanel)

El flujo `.github/workflows/deploy.yml` construye el sitio y sube `dist/` por FTP a `public_html` (nunca toca `/admin`). Se ejecuta:

- con cada push a `main`,
- a mano desde **Actions → Publicar maxop.cl → Run workflow**,
- solo, cada vez que se guarda un servicio, un artículo o los Datos de contacto en WordPress (plugin Maxop Headless 1.1 con el token de GitHub cargado).

Secrets del repositorio (Settings → Secrets and variables → Actions):

| Secret | Valor |
|---|---|
| `FTP_SERVER` | servidor FTP de cPanel, p. ej. `ftp.maxop.cl` |
| `FTP_USERNAME` | usuario de la cuenta FTP (completo, con `@maxop.cl` si lo tiene) |
| `FTP_PASSWORD` | contraseña de esa cuenta FTP |

La carpeta de destino está fija en el workflow (`server-dir: public_html/`, para la cuenta principal de cPanel). Si se usa una cuenta FTP que ya apunta a `public_html`, cambiarla a `./`.
