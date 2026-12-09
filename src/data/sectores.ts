/** Landings por sector para SEO fotovoltaico. Contenido fijo (no se edita en WP). */
import type { Sector } from '../lib/types';

export const sectores: Sector[] = [
  {
    slug: 'agroindustria-y-riego',
    titulo: 'Energía solar para agroindustria y riego',
    nombreCorto: 'Agro y riego',
    bajada: 'Bombeo solar, riego tecnificado, packing y cámaras de frío funcionando con tu propia energía.',
    contenido: `<p>En el campo maulino el mayor gasto eléctrico está en el bombeo y la refrigeración. Diseñamos plantas fotovoltaicas y sistemas de bombeo solar dimensionados a las horas de riego y a la operación de packing y cámaras de frío de cada fundo.</p>
<h2>Proyectos típicos</h2><ul><li>Bombeo solar agrícola y riego tecnificado.</li><li>Plantas solares para packing y cámaras de frío.</li><li>Sistemas agrivoltaicos en predios agrícolas.</li></ul>`,
    beneficios: ['Bombeo en horas de sol con energía propia', 'Menor demanda en horario punta', 'Energía propia para packing y cámaras de frío', 'Ingeniería para predios en Linares, Talca, Curicó y San Javier'],
    seoTitulo: 'Paneles solares para agroindustria y bombeo solar en el Maule | Maxop',
    seoDescripcion: 'Bombeo solar, riego tecnificado y plantas fotovoltaicas para packing y cámaras de frío en Linares, Talca y Curicó. Cotiza con ingenieros SEC.',
  },
  {
    slug: 'plantas-industriales',
    titulo: 'Proyectos fotovoltaicos industriales',
    nombreCorto: 'Industria',
    bajada: 'Autoconsumo solar en techo o suelo para plantas de operación continua. Ingeniería y construcción EPC.',
    contenido: `<p>Desarrollamos plantas solares para industrias y manufactura bajo modalidad EPC: ingeniería, suministro y construcción, con conexión Net Billing hasta 300 kW o autoconsumo en media tensión.</p>`,
    beneficios: ['Reducción de la tarifa eléctrica industrial', 'Depreciación acelerada del activo', 'Net Billing hasta 300 kW', 'Mantenimiento preventivo de la planta'],
    seoTitulo: 'Proyectos fotovoltaicos industriales en Talca, Curicó y Linares | Maxop',
    seoDescripcion: 'Plantas solares en techo o suelo para industrias de la Región del Maule. Ingeniería EPC, Net Billing y certificación SEC TE4.',
  },
  {
    slug: 'locales-comerciales',
    titulo: 'Paneles solares para comercio y PyMEs',
    nombreCorto: 'Comercio',
    bajada: 'Baja la cuenta de luz de tu local, supermercado, oficina o bodega con energía solar.',
    contenido: `<p>Instalamos sistemas fotovoltaicos en locales comerciales, supermercados, strip centers, oficinas y bodegas, con retorno de inversión calculado sobre tu boleta real.</p>`,
    beneficios: ['Ahorro en la cuenta de luz desde el primer mes', 'Inyección de excedentes con Net Billing', 'Financiamiento y leasing', 'Instalación sin detener tu operación'],
    seoTitulo: 'Paneles solares para empresas y comercio en Talca y Linares | Maxop',
    seoDescripcion: 'Energía solar para locales comerciales, supermercados, oficinas y bodegas en la Región del Maule. Cotiza paneles solares comerciales.',
  },
];

