# Guía: configurar el WordPress headless de maxop.cl

WordPress vive en `https://maxop.cl/admin` y solo sirve como panel de contenido.
El sitio público es el Astro estático de esta carpeta, subido a `public_html/`.

## 1. Instalar el plugin (5 min)

1. Usa `wordpress/maxop-headless.zip` (ya viene comprimido).
2. En WP: **Plugins > Añadir nuevo > Subir plugin**, sube el zip y **actívalo**.
3. Ve a **Ajustes > Enlaces permanentes**, elige **Nombre de la entrada** y guarda (esto activa `/wp-json/`).

El plugin agrega:
- Menú **Servicios**: título, contenido, imagen destacada, resumen, ícono, "mostrar en portada", orden y SEO.
- Menú **Datos de contacto**: teléfono, WhatsApp, emails, dirección, horario, redes, mapa y el slider de portada (hasta 3 diapositivas).
- El endpoint del formulario de cotización (`/wp-json/maxop/v1/cotizacion`), que envía un correo al "Email que recibe las cotizaciones".
- Modo headless: si alguien entra a `maxop.cl/admin/` como sitio, lo redirige a `maxop.cl`. El panel sigue en `maxop.cl/admin/wp-admin/`.

No necesita ACF, Elementor ni Contact Form 7.

## 2. Cargar el contenido inicial (5 min)

**Hazlo antes de reemplazar el sitio viejo**, porque las imágenes se descargan desde el WordPress actual.

1. **Herramientas > Importar > WordPress** (instala el importador si lo pide).
2. Sube `wordpress/contenido-inicial.xml`.
3. Asigna los contenidos a tu usuario y marca **"Descargar e importar archivos adjuntos"**.

Quedan cargados los 8 servicios (con imagen, resumen, ícono y SEO) y los 2 artículos de muestra en **Entradas**.
Borra la entrada "¡Hola, mundo!".

## 3. Completar Datos de contacto

Menú **Datos de contacto** > llena los campos > **Guardar**. Si un campo queda vacío, el sitio usa el valor de respaldo.

**Slider de portada** (hasta 3 diapositivas): título, texto de una línea, imagen y botón. La primera es el título principal de la página (H1), así que debe incluir "proyectos fotovoltaicos" o "paneles solares". Las imágenes `instalacion-electrica-para-su-proyecto` y `slider-2` vienen en la importación. Una diapositiva con el título vacío no se muestra.

## 4. El correo del formulario

WordPress envía con `wp_mail()`. En cPanel suele funcionar directo; si los correos no llegan o caen en spam,
instala **WP Mail SMTP** y configúralo con la cuenta `contacto@maxop.cl` del cPanel.

## 5. Publicar o actualizar el sitio

En tu computador, dentro de la carpeta del proyecto:

```bash
npm run build
```

Sube el **contenido** de `dist/` a `public_html/` (Administrador de archivos o FTP). **No borres `public_html/admin/`.**
Antes de subir por primera vez, respalda y retira los archivos del WordPress viejo de `public_html/`
(dejando `admin/`).

Cada vez que el cliente edite servicios, contacto o artículos, repite `npm run build` y sube `dist/`.

## 6. Qué NO se edita desde WordPress

Está fijo en el código (para mantener el alcance acotado):
- Landings solares por sector: `src/data/sectores.ts`
- Página Net Billing: `src/pages/net-billing.astro`
- Nosotros: `src/pages/nosotros.astro`
- Logos de clientes: `src/data/fallback.ts` (`clientes`). Ojo: hoy apuntan a `maxop.cl/wp-content/uploads/...` del sitio viejo; antes de reemplazarlo, copia esas imágenes a `public/img/clientes/` y cambia las rutas.

## Pendientes conocidos

- Logos: copiar `logo-maxop.png` y `logo-maxop-blanco.png` a `public/img/`.
- El texto de "Pruebas RIC 19" en el sitio viejo repetía el de "Calidad de energía"; quedó un texto provisorio para confirmar con el cliente.
- Imágenes de servicios: son las del sitio actual. Conviene reemplazarlas por fotos reales de obras (techos industriales, galpones, predios agrícolas), que es lo que pide la guía SEO del cliente.
