/**
 * Cliente de la REST API del WordPress headless.
 * Todo se lee en tiempo de build (sitio estático). Si WordPress no responde o
 * aún no tiene contenido de un tipo, se usa src/data/fallback.ts para que el build no falle.
 *
 * Desde WP se administran: Servicios (CPT `servicio`), Datos de contacto (página de ajustes) y Artículos (Entradas).
 * El plugin "Maxop Headless" (carpeta /wordpress) agrega al CPT un campo REST `maxop` con los campos extra.
 */
import * as fb from '../data/fallback';
import { articulosMuestra } from '../data/articulos-muestra';
import textosServicios from '../../wordpress/maxop-headless/servicios-contenido.json';
import energiaInicial from '../../wordpress/maxop-headless/energia-contenido.json';
import type { Articulo, Contacto, Imagen, Sector, Servicio } from './types';

const WP_URL = (import.meta.env.WP_URL ?? 'https://maxop.cl/admin').replace(/\/$/, '');
const API = `${WP_URL}/wp-json`;

const cache = new Map<string, Promise<unknown>>();

async function get<T>(path: string): Promise<T | null> {
  if (!cache.has(path)) {
    cache.set(
      path,
      (async () => {
        try {
          // Parámetro anti-caché: el hosting puede guardar respuestas viejas de la API por unos segundos.
          const url = `${API}${path}${path.includes('?') ? '&' : '?'}_nc=${Date.now()}`;
          const res = await fetch(url, { signal: AbortSignal.timeout(15000), headers: { 'Cache-Control': 'no-cache' } });
          if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
          return (await res.json()) as T;
        } catch (err) {
          console.warn(`[wp] No se pudo leer ${path}: ${(err as Error).message}. Uso contenido de respaldo.`);
          return null;
        }
      })(),
    );
  }
  return cache.get(path) as Promise<T | null>;
}

interface WPItem<M> {
  slug: string;
  title: { rendered: string };
  content: { rendered: string };
  excerpt?: { rendered: string };
  date?: string;
  menu_order?: number;
  maxop?: M;
  /** Lo agrega Yoast SEO cuando está activo: título y meta description ya resueltos. */
  yoast_head_json?: { title?: string; description?: string };
  _embedded?: { 'wp:featuredmedia'?: { source_url: string; alt_text: string }[] };
}

const strip = (html = '') => html.replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim();
const decode = (s = '') =>
  s.replace(/&#8212;/g, '—').replace(/&#039;|&#39;/g, "'").replace(/&quot;/g, '"').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&#8211;/g, '–').replace(/&#8217;/g, '’').replace(/&#8220;|&#8221;/g, '"').replace(/&amp;/g, '&').replace(/&nbsp;/g, ' ');

function featured(item: WPItem<unknown>): Imagen | undefined {
  const m = item._embedded?.['wp:featuredmedia']?.[0];
  return m?.source_url ? { url: m.source_url, alt: m.alt_text || decode(item.title.rendered) } : undefined;
}

async function list<M>(type: string): Promise<WPItem<M>[] | null> {
  return get<WPItem<M>[]>(`/wp/v2/${type}?per_page=100&_embed=wp:featuredmedia&orderby=menu_order&order=asc`);
}

/* ---------- Servicios ---------- */
// Si en WordPress el servicio aún tiene el texto corto antiguo, se usa el texto completo del repo
// (el mismo que carga el plugin). Cuando se redacta algo largo en WP, manda WP.
// Título de Yoast, salvo el automático con el nombre por defecto de WordPress ("My Blog").
const yoastTitulo = (t?: string) => (t && !/my blog|mi blog/i.test(t) ? decode(t) : undefined);
function fotoServicio(slug: string, img?: Imagen): Imagen | undefined {
  const f = fb.fotosServicio[slug];
  return f && (!img || img.url.includes(f.antigua)) ? f.imagen : img;
}
function textoServicio(slug: string, html: string): string {
  const largo = (textosServicios as Record<string, string>)[slug];
  return largo && strip(html).split(' ').length < 150 ? largo : html;
}

type ServicioMeta = Pick<Servicio, 'resumen' | 'icono' | 'destacado' | 'seoTitulo' | 'seoDescripcion'>;
export async function getServicios(): Promise<Servicio[]> {
  const data = await list<ServicioMeta>('servicio');
  if (!data?.length) return fb.servicios;
  return data.map((s, i) => ({
    slug: s.slug,
    titulo: decode(s.title.rendered),
    contenido: textoServicio(s.slug, s.content.rendered),
    imagen: fotoServicio(s.slug, featured(s)),
    orden: s.menu_order ?? i,
    resumen: s.maxop?.resumen || strip(s.excerpt?.rendered),
    icono: s.maxop?.icono || 'rayo',
    destacado: !!s.maxop?.destacado,
    seoTitulo: yoastTitulo(s.yoast_head_json?.title) || s.maxop?.seoTitulo,
    seoDescripcion: decode(s.yoast_head_json?.description) || s.maxop?.seoDescripcion,
  }));
}

/* ---------- Energía solar: sectores y Net Billing ---------- */
type EnergiaMeta = { nombreCorto?: string; bajada?: string; beneficios?: string[]; icono?: string };
type EnergiaInicial = { slug: string; titulo: string; nombreCorto: string; bajada: string; beneficios: string[]; icono: string; contenido: string; seo: { titulo: string; desc: string } };
const energiaRespaldo: Sector[] = (energiaInicial as EnergiaInicial[]).map((e) => ({
  slug: e.slug, titulo: e.titulo, nombreCorto: e.nombreCorto, bajada: e.bajada, contenido: e.contenido,
  beneficios: e.beneficios, icono: e.icono, seoTitulo: e.seo.titulo, seoDescripcion: e.seo.desc,
}));

/** Devuelve los sectores (para menú, portada y /energia-solar/) y la página de Net Billing. */
export async function getEnergia(): Promise<{ sectores: Sector[]; netBilling: Sector }> {
  const data = await list<EnergiaMeta>('energia');
  const todos: Sector[] = data?.length
    ? data.map((e) => {
        const ref = energiaRespaldo.find((r) => r.slug === e.slug);
        return {
          slug: e.slug,
          titulo: decode(e.title.rendered),
          nombreCorto: e.maxop?.nombreCorto || ref?.nombreCorto || decode(e.title.rendered),
          bajada: e.maxop?.bajada || ref?.bajada || '',
          contenido: e.content.rendered,
          beneficios: e.maxop?.beneficios?.length ? e.maxop.beneficios : ref?.beneficios ?? [],
          icono: e.maxop?.icono || ref?.icono,
          imagen: featured(e),
          seoTitulo: yoastTitulo(e.yoast_head_json?.title) || ref?.seoTitulo,
          seoDescripcion: decode(e.yoast_head_json?.description) || ref?.seoDescripcion,
        };
      })
    : energiaRespaldo;
  // Beneficio que pidió el cliente en las 3 landings de sector (agro, industria y comercio).
  const EXCEDENTES = 'Excedentes a otras cuentas (mismo RUT y distribuidora)';
  // Cliente (10 dic): no encasillar a las PyMEs solo en comercio.
  const sinPymes = (t?: string) => t?.replace(/para comercio y PyMEs/gi, 'comerciales').replace(/ y PyMEs/gi, '');
  for (const e of todos) {
    e.titulo = sinPymes(e.titulo)!;
    e.nombreCorto = sinPymes(e.nombreCorto)!;
    e.seoTitulo = sinPymes(e.seoTitulo);
  }
  for (const e of todos) {
    if (e.slug !== 'net-billing' && !e.beneficios.some((b) => /otras cuentas/i.test(b))) e.beneficios = [...e.beneficios, EXCEDENTES];
  }
  const netBilling = todos.find((e) => e.slug === 'net-billing') ?? energiaRespaldo.find((e) => e.slug === 'net-billing')!;
  return { sectores: todos.filter((e) => e.slug !== 'net-billing'), netBilling };
}

/** Separa las "Preguntas frecuentes" (h3 + párrafos) del resto del texto, para mostrarlas como acordeón. */
export function separarFaq(html: string): { cuerpo: string; faqs: { q: string; a: string }[] } {
  const m = html.match(/<h2[^>]*>\s*Preguntas frecuentes\s*<\/h2>/i);
  if (!m || m.index === undefined) return { cuerpo: html, faqs: [] };
  const cuerpo = html.slice(0, m.index);
  const resto = html.slice(m.index + m[0].length);
  const faqs: { q: string; a: string }[] = [];
  const re = /<h3[^>]*>([\s\S]*?)<\/h3>([\s\S]*?)(?=<h[23][^>]*>|$)/gi;
  let r: RegExpExecArray | null;
  while ((r = re.exec(resto))) faqs.push({ q: strip(r[1]), a: r[2].trim() });
  return { cuerpo, faqs };
}

/* ---------- Datos de contacto y portada (página de ajustes) ---------- */
export async function getContacto(): Promise<Contacto> {
  const data = await get<Partial<Contacto>>('/maxop/v1/ajustes');
  if (!data) return fb.contacto;
  // Campo vacío en WP => valor de respaldo, así nunca queda un hueco en el sitio.
  const merged = { ...fb.contacto };
  for (const [k, v] of Object.entries(data)) {
    if (v !== '' && v !== null && v !== undefined && !(Array.isArray(v) && v.length === 0)) {
      (merged as Record<string, unknown>)[k] = v;
    }
  }
  // Portada editable en WP (Datos de contacto). Sin diapositivas en WP => las del código.
  // Diapositiva sin foto en WP => la foto actual del código (con su versión móvil).
  const wpSlides = Array.isArray(data.slides) ? data.slides.filter((sl) => sl && sl.titulo) : [];
  merged.slides = wpSlides.length
    ? wpSlides.map((sl, i) => {
        const ref = fb.contacto.slides[i] ?? fb.contacto.slides[0];
        if (sl.imagen?.url) return { ...ref, ...sl, imagenMovil: undefined, espejo: false, posicion: undefined };
        return { ...ref, ...sl, imagen: ref.imagen };
      })
    : fb.contacto.slides;
  return merged;
}

/* ---------- Artículos (Entradas de WP) ---------- */
export async function getArticulos(): Promise<Articulo[]> {
  const raw = await get<WPItem<never>[]>('/wp/v2/posts?per_page=100&_embed=wp:featuredmedia');
  // Se ignora la entrada de ejemplo que trae WordPress al instalarse.
  const data = raw?.filter((p) => !['hola-mundo', 'hello-world'].includes(p.slug));
  if (!data?.length) return articulosMuestra;
  return data.map((p) => ({
    slug: p.slug,
    titulo: decode(p.title.rendered),
    extracto: strip(p.excerpt?.rendered),
    contenido: p.content.rendered,
    fecha: p.date ?? '',
    imagen: featured(p),
    seoTitulo: yoastTitulo(p.yoast_head_json?.title),
    seoDescripcion: decode(p.yoast_head_json?.description) || undefined,
  }));
}

export const formEndpoint = `${(import.meta.env.PUBLIC_WP_URL ?? WP_URL).replace(/\/$/, '')}/wp-json/maxop/v1/cotizacion`;
