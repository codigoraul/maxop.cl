import contenidos from '../../wordpress/maxop-headless/servicios-contenido.json';
/**
 * Contenido de respaldo.
 * Se usa solo cuando WordPress no responde o todavía no tiene cargado ese tipo de contenido.
 * Una vez configurado el WP headless, TODO esto se edita desde el panel de WordPress.
 */
import type { Cliente, Contacto, Servicio } from '../lib/types';

/** Imágenes del sitio anterior, copiadas a public/img/wp/ con `npm run imagenes`. */
const up = (f: string) => `/img/wp/${f}`;
/** Si la imagen local aún no se descargó, se usa la del sitio anterior. */
/** Imágenes externas con licencia libre: ruta local → original (npm run imagenes las descarga). */
export const externas: Record<string, string> = {
  '/img/hero/tecnico-paneles-solares.jpg': 'https://images.unsplash.com/photo-1719848576338-9516ba7ccd8b?fm=jpg&q=75&w=2400&fit=crop',
  '/img/clientes/ecokorp.png': 'https://www.ecokorp.cl/wp-content/uploads/2023/12/cropped-cropped-cropped-cropped-Cajas_Kflock_4800._page-0001-removebg-preview-e1702644222886-1.png',
  '/img/clientes/berries-chile.png': 'https://www.berries-chile.com/img/Logo_Berries_horizontal.png',
  '/img/clientes/hospital-linares.png': 'https://www.hospitaldelinares.gob.cl/wp-content/banners/logo.png',
};
export const remoto = (url: string) => externas[url] ?? url.replace(/^\/img\/wp\//, 'https://maxop.cl/wp-content/uploads/');

export const contacto: Contacto = {
  empresa: 'Maxop Ingeniería y Negocios',
  telefono: '+56 9 9432 9729',
  whatsapp: '56994329729',
  email: 'contacto@maxop.cl',
  direccion: 'Manuel Rodríguez 851',
  comuna: 'Linares',
  region: 'Región del Maule',
  horario: 'Lunes a viernes, 9:30 a 18:00',
  facebook: 'https://web.facebook.com/maxopchile',
  linkedin: 'https://www.linkedin.com/company/maxop-chile',
  slides: [
    {
      titulo: 'Proyectos fotovoltaicos para la Región del Maule',
      bajada: 'Reduce los costos eléctricos de tu industria, agroindustria o local comercial con proyectos fotovoltaicos de alto rendimiento y a la medida, según el histórico de consumos y considerando ampliaciones futuras.',
      imagen: { url: '/img/hero/tecnico-paneles-solares.webp', alt: 'Técnico instalando paneles solares en techo industrial' },
      imagenMovil: '/img/hero/tecnico-paneles-solares-900.webp',
      espejo: true,
      botonTexto: 'Ver soluciones solares',
      botonUrl: '/energia-solar/',
    },
    {
      titulo: 'Instalaciones eléctricas en baja y media tensión',
      bajada: 'Instaladores certificados SEC Clase A, desde la asesoría hasta la operación y el mantenimiento.',
      imagen: { url: '/img/hero/electricista-maxop.webp', alt: 'Electricista de Maxop con casco trabajando en un tablero eléctrico' },
      imagenMovil: '/img/hero/electricista-maxop-900.webp',
      posicion: 'center 25%',
      botonTexto: 'Ver servicios',
      botonUrl: '/servicios/',
    },
  ],
  aniosExperiencia: 5,
  zonaCobertura: ['Linares', 'Talca', 'Curicó', 'San Javier', 'Parral', 'Cauquenes', 'Molina', 'Constitución'],
};

export const servicios: Servicio[] = [
  {
    slug: 'generacion-fotovoltaica',
    titulo: 'Generación fotovoltaica',
    resumen: 'Plantas solares en techo o suelo para autoconsumo y Net Billing, desde el estudio de factibilidad hasta la puesta en marcha.',
    contenido: `<p>Desarrollamos proyectos fotovoltaicos llave en mano para empresas: evaluación del consumo, diseño, ingeniería, suministro de equipos, construcción, declaración TE4 ante la SEC y conexión a la distribuidora bajo la Ley de Generación Distribuida (Net Billing, hasta 300 kW).</p>
<h2>Qué incluye</h2>
<ul><li>Estudio de consumo y simulación de generación.</li><li>Cálculo de retorno de inversión (ROI) y plazo de recuperación.</li><li>Ingeniería de detalle y estructuras para techo o suelo.</li><li>Tramitación SEC (TE4) y Net Billing con la distribuidora.</li><li>Monitoreo y mantenimiento preventivo.</li></ul>`,
    imagen: { url: up('2025/07/Generacion-fotovoltaica.png'), alt: 'Planta de paneles solares' },
    icono: 'sol',
    destacado: true,
    orden: 1,
    seoTitulo: 'Proyectos fotovoltaicos para empresas en el Maule | Maxop',
    seoDescripcion: 'Paneles solares y plantas fotovoltaicas para empresas de toda la Región del Maule. Net Billing, TE4 SEC y mantenimiento. Cotiza tu proyecto.',
  },
  {
    slug: 'instalador-certificado-sec-clase-a',
    titulo: 'Instalador certificado SEC Clase A',
    resumen: 'Instalación, mantenimiento y reparación de sistemas eléctricos en baja y media tensión, con cumplimiento normativo.',
    contenido: '<p>Profesionales con licencia SEC Clase A para proyectos eléctricos de baja y media tensión: empalmes, tableros, alimentadores, subestaciones y regularizaciones (TE1).</p>',
    imagen: { url: up('2025/07/instalador-certificado-sec.png'), alt: 'Instalador eléctrico certificado SEC' },
    icono: 'rayo',
    destacado: true,
    orden: 2,
  },
  {
    slug: 'eficiencia-energetica',
    titulo: 'Eficiencia energética',
    resumen: 'Análisis tarifario y corrección del factor de potencia para bajar la cuenta de luz de tu empresa.',
    contenido: '<p>Analizamos tu tarifa (BT2, BT4.3, AT4.3 y otras), detectamos cobros por factor de potencia y demanda, y proponemos bancos de condensadores, cambio de tarifa o generación solar.</p>',
    imagen: { url: up('2025/07/eficiencia-energetica.png'), alt: 'Análisis de eficiencia energética' },
    icono: 'grafico',
    destacado: true,
    orden: 3,
  },
  {
    slug: 'calidad-de-energia',
    titulo: 'Calidad de energía',
    resumen: 'Monitoreo y análisis de armónicos, variaciones de tensión y desbalances en tu instalación.',
    contenido: '<p>Instalamos analizadores de redes para detectar y evaluar problemas de calidad de energía que dañan equipos y elevan costos.</p>',
    imagen: { url: up('2025/07/calidad-de-energia.png'), alt: 'Analizador de calidad de energía' },
    icono: 'onda',
    destacado: false,
    orden: 4,
  },
  {
    slug: 'sistemas-de-puesta-a-tierra',
    titulo: 'Sistemas de puesta a tierra',
    resumen: 'Medición, diseño y construcción de mallas de puesta a tierra certificadas.',
    contenido: '<p>Medimos resistividad del terreno, diseñamos y construimos mallas a tierra, y entregamos certificación.</p>',
    imagen: { url: up('2025/07/sistemas-de-puesta-a-tierra.jpg'), alt: 'Malla de puesta a tierra' },
    icono: 'tierra',
    destacado: false,
    orden: 5,
  },
  {
    slug: 'pruebas-ric-19',
    titulo: 'Pruebas RIC 19',
    resumen: 'Pruebas y mediciones exigidas por el pliego técnico RIC 19 para la puesta en servicio de instalaciones.',
    contenido: '<p>Realizamos las pruebas y mediciones que exige el pliego RIC N°19 antes de declarar una instalación. <em>(Texto por confirmar con el cliente.)</em></p>',
    imagen: { url: up('2025/07/pruebas-ric-19.png'), alt: 'Pruebas eléctricas RIC 19' },
    icono: 'check',
    destacado: false,
    orden: 6,
  },
  {
    slug: 'simulacion-y-verificacion',
    titulo: 'Simulación y verificación',
    resumen: 'Simulación de flujos de potencia para sistemas pequeños o grandes, plantas de generación e industria.',
    contenido: '<p>Modelamos y verificamos instalaciones eléctricas y plantas de generación antes de construir.</p>',
    imagen: { url: up('2025/07/simulacion-y-verificacion.png'), alt: 'Simulación eléctrica' },
    icono: 'chip',
    destacado: false,
    orden: 7,
  },
  {
    slug: 'iluminacion-en-el-trabajo',
    titulo: 'Iluminación en el trabajo',
    resumen: 'Medición y proyectos de iluminación para cumplir la norma RIC 10 en espacios de trabajo.',
    contenido: '<p>Medimos niveles de iluminación y diseñamos soluciones LED que cumplen la normativa y reducen consumo.</p>',
    imagen: { url: up('2025/07/iluminacion-en-el-trabajo.png'), alt: 'Iluminación industrial' },
    icono: 'ampolleta',
    destacado: false,
    orden: 8,
  },
];

// Texto completo de cada servicio: misma fuente que carga el plugin en WordPress.
for (const s of servicios) {
  const html = (contenidos as Record<string, string>)[s.slug];
  if (html) s.contenido = html;
}

/**
 * Fotos nuevas de servicios que reemplazan a la imagen antigua del sitio viejo.
 * Solo se aplican mientras en WordPress siga la imagen antigua (si se sube otra en WP, manda WP).
 */
export const fotosServicio: Record<string, { antigua: string; imagen: { url: string; alt: string } }> = {
  'generacion-fotovoltaica': {
    antigua: 'Generacion-fotovoltaica',
    imagen: {
      url: '/img/servicios/paneles-piso-atardecer.jpg',
      alt: 'Paneles solares instalados a piso sobre pasto al atardecer',
    },
  },
  'iluminacion-en-el-trabajo': {
    antigua: 'iluminacion-en-el-trabajo',
    imagen: {
      url: 'https://images.unsplash.com/photo-1586528116022-aeda1613c63d?fm=jpg&q=75&w=1600&fit=crop',
      alt: 'Trabajadores en un centro de distribución bien iluminado con luminarias LED',
    },
  },
};
for (const s of servicios) {
  const f = fotosServicio[s.slug];
  if (f) s.imagen = f.imagen;
}

/** Logos de clientes: fijos en el código (no se administran desde WP). */
const logo = (f: string, nombre: string): Cliente => ({ nombre, logo: { url: up(`2025/07/${f}`), alt: nombre } });
export const clientes: Cliente[] = [
  // Empresas privadas primero (pedido del cliente, 9 dic)
  { nombre: 'Ecokorp', logo: { url: '/img/clientes/ecokorp.png', alt: 'Ecokorp' } },
  { nombre: 'Berries Chile', logo: { url: '/img/clientes/berries-chile.png', alt: 'Berries Chile' } },
  logo('hopital-talca.jpeg', 'Hospital Regional de Talca'),
  { nombre: 'Hospital de Linares', logo: { url: '/img/clientes/hospital-linares.png', alt: 'Hospital de Linares' } },
  logo('servicio-salud-maule.jpg', 'Servicio de Salud Maule'),
  logo('Municipalidad-talca.jpeg', 'Municipalidad de Talca'),
  logo('linares.jpg', 'Municipalidad de Linares'),
  logo('cauquenes.jpg', 'Municipalidad de Cauquenes'),
  logo('sanjavier.jpg', 'Municipalidad de San Javier'),
  logo('yerbas-buenas.jpg', 'Municipalidad de Yerbas Buenas'),
  logo('curico.jpg', 'Municipalidad de Curicó'),
  logo('pelarco.jpg', 'Municipalidad de Pelarco'),
  logo('san-nicolas.jpg', 'Municipalidad de San Nicolás'),
  logo('muni-pucon.jpg', 'Municipalidad de Pucón'),
  logo('deportes-curico.jpg', 'Deportes Curicó'),
];
