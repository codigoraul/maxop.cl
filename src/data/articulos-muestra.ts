/**
 * Artículos de muestra (copiados del sitio actual).
 * Se muestran solo mientras WordPress no tenga Entradas publicadas.
 * Para reemplazarlos: WordPress > Entradas > Añadir nueva (o importar wordpress/contenido-inicial.xml).
 */
import type { Articulo } from '../lib/types';

export const articulosMuestra: Articulo[] = [
  {
    slug: 'preguntas-frecuentes-sobre-proyectos-fotovoltaicos',
    titulo: 'Preguntas frecuentes sistemas fotovoltaicos',
    fecha: '2025-07-17T05:54:24',
    extracto: 'Diseñamos proyectos fotovoltaicos a la medida de cada instalación para que pagues lo menos posible en tu boleta de luz y tu inversión tenga el mayor retorno.',
    imagen: { url: '/img/wp/2025/07/Preguntas-frecuentes-sobre-proyectos-fotovoltaicos.jpg', alt: 'Paneles solares al atardecer' },
    contenido: `<p>En Maxop nos diferenciamos porque diseñamos proyectos fotovoltaicos “a la medida” según los requerimientos energéticos de cada instalación, vale decir, determinamos el “proyecto óptimo” que necesitas para pagar lo menos posible en tu boleta de la luz y hacer que tu inversión tenga un mayor retorno.</p>
<h2>¿Cuáles son los beneficios?</h2>
<ul><li>Ahorro de costos en tus boletas de energía eléctrica con la inyección de excedentes.</li><li>Podrás consumir tu propia energía.</li><li>Ya no serán relevantes los aumentos del precio de la electricidad.</li></ul>
<h2>¿La evaluación tiene algún costo?</h2>
<p>Nuestro equipo te asesorará sin ningún costo para ti $0.</p>
<h2>¿Cuánto costará mi proyecto solar?</h2>
<p>Dependerá de los requerimientos energéticos de tu instalación y del espacio disponible para instalar paneles. Se sabrá una vez que analicemos la información.</p>
<h2>¿Incluye certificaciones y conexiones?</h2>
<p>La instalación tendrá certificación de la Superintendencia de Electricidad y Combustible “SEC”, la que permitirá que la empresa distribuidora CGE conecte la planta solar a la red eléctrica.</p>
<h2>¿Cuánto tiempo dura una planta solar?</h2>
<p>Las plantas fotovoltaicas se proyectan a 25 años y empiezan a ahorrar desde el minuto que empiezan a funcionar.</p>
<h2>¿Cuánto tiempo se demora en pagar una planta solar?</h2>
<p>Por lo general, entre 5 y 6 años dependiendo de situaciones particulares de cada proyecto, el resto del tiempo (20 años) es ganancia. En la evaluación que entregamos sin costo se detalla esta información.</p>
<h2>¿Puedo monitorear desde mi celular el funcionamiento de mi planta solar?</h2>
<p>Te entregaremos acceso a una aplicación para que puedas ver en tiempo real el funcionamiento de la planta y toda la información relacionada con la energía que ha generado en el tiempo (por día, por mes y por año).</p>
<h2>¿Qué necesito para partir?</h2>
<p>Sólo necesitas enviar la siguiente información:</p>
<ul><li>Copia de la última boleta de electricidad.</li><li>Ubicación donde se instalará el sistema fotovoltaico.</li></ul>
<p>Somos profesionales certificados “clase A” (la más alta) por la Superintendencia de Electricidad y Combustible SEC y somos de Linares.</p>
<p>¿Listo para ahorrar y ser más sostenible?</p>`,
  },
  {
    slug: 'como-saber-si-tengo-problemas-de-voltaje-en-mi-instalacion',
    titulo: '¿Problemas de voltaje en la instalación?',
    fecha: '2018-03-28T03:47:03',
    extracto: 'Qué rangos de tensión exige la Norma Técnica de Calidad de Servicio y cómo verificar si tu instalación los cumple.',
    imagen: { url: '/img/wp/2018/03/como-saber-si-tengo-problemas-de-voltaje-en-mi-instalacion.jpg', alt: 'Técnico midiendo voltaje en tablero eléctrico' },
    contenido: `<p>Según la Norma Técnica de Calidad de Servicio para Sistemas de Distribución, en estado normal y durante el 95% del tiempo de cualquiera semana del año o de siete días corridos de medición y registro, los valores eficaces de la tensión en el punto de conexión de los usuarios, promediados en 10 minutos, deberán ser tales que la regulación de tensión se mantenga dentro de los límites que fija la norma.</p>
<p>Sin perjuicio de lo anterior, en Estado Normal o Estado Anormal, todos los valores eficaces de la tensión, promediados en 10 minutos para todos los tipos de redes, en BT y MT, deberán situarse dentro del intervalo Vn – 15% y Vn + 10%.</p>
<p>En la práctica, en <strong>baja tensión</strong> el voltaje monofásico medido debe estar dentro del rango de 187 y 242 Volt y el voltaje trifásico medido debe estar dentro del rango de 323 y 418 Volt.</p>
<p>Para verificar el cumplimiento de los valores exigidos por la norma y resolver controversias con la empresa distribuidora de energía, es necesario emplear medidores clase A que cumplan con la norma IEC 61000-4-30: 2015.</p>
<p>Si necesitas ayuda con este tema, no dudes en contactarnos.</p>`,
  },
];
