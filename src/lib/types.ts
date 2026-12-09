export interface Imagen {
  url: string;
  alt: string;
}

export interface Servicio {
  slug: string;
  titulo: string;
  resumen: string;
  contenido: string; // HTML
  imagen?: Imagen;
  icono?: string; // nombre de icono (ver Icon.astro)
  destacado: boolean; // se muestra en portada
  orden: number;
  seoTitulo?: string;
  seoDescripcion?: string;
}

/** Landings por sector: contenido fijo en el código (src/data/sectores.ts), no en WP. */
export interface Sector {
  slug: string;
  titulo: string; // "Energía solar para agroindustria y riego"
  nombreCorto: string; // "Agro y riego"
  bajada: string;
  contenido: string; // HTML
  beneficios: string[];
  imagen?: Imagen;
  seoTitulo: string;
  seoDescripcion: string;
}

export interface Contacto {
  empresa: string;
  telefono: string;
  whatsapp: string; // solo dígitos con código país: 56994329729
  email: string;
  direccion: string;
  comuna: string;
  region: string;
  horario: string;
  mapaUrl?: string;
  facebook?: string;
  linkedin?: string;
  instagram?: string;
  slides: Slide[]; // slider de portada (1 a 3)
  aniosExperiencia: number;
  zonaCobertura: string[];
}

export interface Cliente {
  nombre: string;
  logo: Imagen;
}

export interface Articulo {
  slug: string;
  titulo: string;
  extracto: string;
  contenido: string; // HTML
  fecha: string; // ISO
  imagen?: Imagen;
  seoTitulo?: string; // desde Yoast
  seoDescripcion?: string;
}

export interface Slide {
  espejo?: boolean; // invierte la foto horizontalmente
  imagenMovil?: string; // versión liviana para celular
  posicion?: string; // background-position, p. ej. 'center 60%'
  titulo: string;
  bajada: string;
  imagen?: Imagen;
  botonTexto: string;
  botonUrl: string;
}
