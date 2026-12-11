<?php
/**
 * Plugin Name: Maxop Headless
 * Description: Convierte este WordPress en el panel de contenido de maxop.cl (Astro). Agrega Servicios, la página "Datos de contacto" y el endpoint del formulario de cotización.
 * Version: 1.4.7
 * Author: diseñopaginas.cl
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: maxop-headless
 */

if (!defined('ABSPATH')) exit;

const MAXOP_OPCION = 'maxop_ajustes';
const MAXOP_SITIO = 'https://maxop.cl';
const MAXOP_REPO = 'codigoraul/maxop.cl'; // repositorio de GitHub que publica el sitio

/** Íconos disponibles (deben existir en src/components/Icon.astro). */
function maxop_iconos(): array {
    return [
        'sol' => 'Sol', 'panel' => 'Panel solar', 'rayo' => 'Rayo', 'grafico' => 'Gráfico',
        'onda' => 'Onda', 'tierra' => 'Puesta a tierra', 'check' => 'Check', 'chip' => 'Chip',
        'ampolleta' => 'Ampolleta', 'hoja' => 'Hoja', 'fabrica' => 'Fábrica', 'tienda' => 'Tienda',
        'escudo' => 'Escudo', 'moneda' => 'Moneda',
    ];
}

/* =========================================================
 * 1. Tipo de contenido: Servicios
 * ========================================================= */
add_action('init', function () {
    register_post_type('servicio', [
        'labels' => [
            'name' => 'Servicios', 'singular_name' => 'Servicio', 'add_new' => 'Añadir servicio',
            'add_new_item' => 'Añadir nuevo servicio', 'edit_item' => 'Editar servicio', 'all_items' => 'Todos los servicios',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'servicio',
        'menu_icon' => 'dashicons-lightbulb',
        'menu_position' => 5,
        'has_archive' => false,
        'rewrite' => ['slug' => 'servicios'],
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'],
    ]);
});

add_action('add_meta_boxes', function () {
    add_meta_box('maxop_servicio', 'Datos del servicio para el sitio', 'maxop_metabox_servicio', 'servicio', 'normal', 'high');
});

function maxop_metabox_servicio(WP_Post $post) {
    wp_nonce_field('maxop_servicio', 'maxop_servicio_nonce');
    $m = fn($k) => get_post_meta($post->ID, $k, true);
    $icono = $m('maxop_icono') ?: 'rayo';
    ?>
    <p><label><strong>Resumen corto</strong> (aparece en las tarjetas, 1 o 2 frases)<br>
        <textarea name="maxop_resumen" rows="3" style="width:100%"><?php echo esc_textarea($m('maxop_resumen')); ?></textarea></label></p>
    <p><label><strong>Ícono</strong><br><select name="maxop_icono">
        <?php foreach (maxop_iconos() as $k => $v) : ?>
            <option value="<?php echo esc_attr($k); ?>" <?php selected($icono, $k); ?>><?php echo esc_html($v); ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <p><label><input type="checkbox" name="maxop_destacado" value="1" <?php checked($m('maxop_destacado'), '1'); ?>>
        Mostrar en la portada (se muestran los 3 primeros destacados, según el campo "Orden")</label></p>
    <hr>
    <p><label><strong>Título SEO</strong> (opcional, máx. 60 caracteres)<br>
        <input type="text" name="maxop_seo_titulo" maxlength="70" style="width:100%" value="<?php echo esc_attr($m('maxop_seo_titulo')); ?>"></label></p>
    <p><label><strong>Descripción SEO</strong> (opcional, máx. 160 caracteres)<br>
        <textarea name="maxop_seo_descripcion" rows="2" maxlength="170" style="width:100%"><?php echo esc_textarea($m('maxop_seo_descripcion')); ?></textarea></label></p>
    <p class="description">La imagen del servicio es la <strong>Imagen destacada</strong> (columna derecha). El orden se define en "Atributos &gt; Orden".</p>
    <?php
}

add_action('save_post_servicio', function ($post_id) {
    if (!isset($_POST['maxop_servicio_nonce']) || !wp_verify_nonce($_POST['maxop_servicio_nonce'], 'maxop_servicio')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    update_post_meta($post_id, 'maxop_resumen', sanitize_textarea_field(wp_unslash($_POST['maxop_resumen'] ?? '')));
    $icono = sanitize_key($_POST['maxop_icono'] ?? 'rayo');
    update_post_meta($post_id, 'maxop_icono', array_key_exists($icono, maxop_iconos()) ? $icono : 'rayo');
    update_post_meta($post_id, 'maxop_destacado', empty($_POST['maxop_destacado']) ? '' : '1');
    update_post_meta($post_id, 'maxop_seo_titulo', sanitize_text_field(wp_unslash($_POST['maxop_seo_titulo'] ?? '')));
    update_post_meta($post_id, 'maxop_seo_descripcion', sanitize_textarea_field(wp_unslash($_POST['maxop_seo_descripcion'] ?? '')));
});

/* Campo REST "maxop" con los datos extra ya listos para Astro. */
add_action('rest_api_init', function () {
    register_rest_field('servicio', 'maxop', [
        'get_callback' => function ($p) {
            $id = $p['id'];
            return [
                'resumen' => (string) get_post_meta($id, 'maxop_resumen', true),
                'icono' => get_post_meta($id, 'maxop_icono', true) ?: 'rayo',
                'destacado' => get_post_meta($id, 'maxop_destacado', true) === '1',
                'seoTitulo' => (string) get_post_meta($id, 'maxop_seo_titulo', true),
                'seoDescripcion' => (string) get_post_meta($id, 'maxop_seo_descripcion', true),
            ];
        },
        'schema' => ['type' => 'object', 'context' => ['view', 'edit']],
    ]);
});

/* =========================================================
 * 2. Ajustes > Datos de contacto
 * ========================================================= */
function maxop_campos(): array {
    return [
        'Formulario de cotización' => [
            'email_formulario' => ['Correos que reciben las cotizaciones', 'emails', 'Uno o varios, separados por coma. Ej: gerardo.ojeda.rojas@gmail.com, contacto@maxop.cl'],
        ],
        'Datos que se muestran en el sitio' => [
            'telefono' => ['Teléfono', 'text', 'Ej: +56 9 9432 9729'],
            'whatsapp' => ['WhatsApp (solo números, con 56)', 'text', 'Ej: 56994329729'],
            'email' => ['Email', 'email', 'Ej: contacto@maxop.cl'],
            'direccion' => ['Dirección', 'text', 'Ej: Manuel Rodríguez 851'],
            'comuna' => ['Comuna', 'text', 'Ej: Linares'],
            'horario' => ['Horario de atención', 'text', 'Ej: Lunes a viernes, 9:30 a 18:00'],
        ],
        'Portada: diapositiva 1' => [
            'slide1_titulo' => ['Título', 'text', 'Es el título principal de la página. Conviene que diga "proyectos fotovoltaicos".'],
            'slide1_bajada' => ['Texto bajo el título', 'textarea', 'Una o dos frases.'],
            'slide1_boton_texto' => ['Texto del botón', 'text', 'Ej: Ver soluciones solares'],
            'slide1_boton_url' => ['Enlace del botón', 'text', 'Ej: /energia-solar/ o /servicios/'],
        ],
        'Portada: diapositiva 2' => [
            'slide2_titulo' => ['Título', 'text', 'Deja vacío para ocultar esta diapositiva.'],
            'slide2_bajada' => ['Texto bajo el título', 'textarea', 'Una o dos frases.'],
            'slide2_boton_texto' => ['Texto del botón', 'text', 'Ej: Ver soluciones solares'],
            'slide2_boton_url' => ['Enlace del botón', 'text', 'Ej: /energia-solar/ o /servicios/'],
        ],
        'Publicación automática (solo para el diseñador web, no modificar)' => [
            'github_token' => ['Token de GitHub', 'password', 'Déjalo vacío para conservar el que ya está guardado.'],
        ],
    ];
}

add_action('admin_menu', function () {
    add_menu_page('Datos de contacto', 'Datos de contacto', 'manage_options', 'maxop-contacto', 'maxop_pagina_ajustes', 'dashicons-phone', 4);
});

add_action('admin_init', function () {
    register_setting('maxop_contacto', MAXOP_OPCION, ['type' => 'array', 'sanitize_callback' => 'maxop_sanitizar']);
});

function maxop_sanitizar($in): array {
    $out = [];
    foreach (maxop_campos() as $grupo) {
        foreach ($grupo as $k => $def) {
            $v = wp_unslash($in[$k] ?? '');
            switch ($def[1]) {
                case 'email': $out[$k] = sanitize_email($v); break;
                case 'emails': $out[$k] = implode(', ', array_filter(array_map('sanitize_email', explode(',', $v)), 'is_email')); break;
                case 'url': $out[$k] = esc_url_raw($v); break;
                case 'number': $out[$k] = absint($v); break;
                case 'imagen': $out[$k] = absint($v); break;
                case 'textarea': $out[$k] = sanitize_textarea_field($v); break;
                default: $out[$k] = sanitize_text_field($v);
            }
        }
    }
    $out['whatsapp'] = preg_replace('/\D/', '', $out['whatsapp'] ?? '');
    // El token no se muestra en el formulario: si viene vacío se conserva el guardado.
    $antes = get_option(MAXOP_OPCION, []);
    if (($out['github_token'] ?? '') === '') $out['github_token'] = $antes['github_token'] ?? '';
    if (!empty($in['github_token_borrar'])) $out['github_token'] = '';
    return $out;
}

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos($hook, 'maxop-contacto') !== false) wp_enqueue_media();
});

function maxop_pagina_ajustes() {
    $o = get_option(MAXOP_OPCION, []);
    ?>
    <div class="wrap">
        <h1>Datos de contacto</h1>
        <?php
        $err = get_option('maxop_ultimo_error_correo');
        $ok = get_option('maxop_ultimo_correo_ok');
        if ($ok) echo '<div class="notice notice-success"><p>Último correo de cotización enviado: ' . esc_html($ok) . '</p></div>';
        if ($err) echo '<div class="notice notice-error"><p>Último error al enviar correo: ' . esc_html($err) . '</p></div>';
        ?>
        <p>Al guardar, el sitio maxop.cl se actualiza solo en 2 a 3 minutos.</p>
        <form method="post" action="options.php">
            <?php settings_fields('maxop_contacto'); ?>
            <?php foreach (maxop_campos() as $titulo => $grupo) : ?>
                <h2><?php echo esc_html($titulo); ?></h2>
                <table class="form-table" role="presentation">
                <?php foreach ($grupo as $k => $def) :
                    $name = MAXOP_OPCION . "[$k]"; $val = $o[$k] ?? '';
                    if ($k === 'email_formulario' && $val === '') $val = MAXOP_EMAILS_COTIZACION; ?>
                    <tr><th scope="row"><label for="maxop_<?php echo esc_attr($k); ?>"><?php echo esc_html($def[0]); ?></label></th><td>
                    <?php if ($def[1] === 'textarea') : ?>
                        <textarea id="maxop_<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($name); ?>" rows="3" class="large-text"><?php echo esc_textarea($val); ?></textarea>
                    <?php elseif ($def[1] === 'imagen') :
                        $url = $val ? wp_get_attachment_image_url((int) $val, 'medium') : ''; ?>
                        <input type="hidden" id="maxop_<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($val); ?>">
                        <img id="maxop_<?php echo esc_attr($k); ?>_prev" src="<?php echo esc_url($url); ?>" style="max-width:320px;display:<?php echo $url ? 'block' : 'none'; ?>;margin-bottom:8px;border-radius:6px">
                        <button type="button" class="button maxop-img" data-campo="maxop_<?php echo esc_attr($k); ?>">Elegir imagen</button>
                        <button type="button" class="button-link maxop-img-quitar" data-campo="maxop_<?php echo esc_attr($k); ?>">Quitar</button>
                    <?php elseif ($def[1] === 'password') : ?>
                        <input type="password" id="maxop_<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($name); ?>" value="" autocomplete="new-password" class="regular-text" placeholder="<?php echo $val ? '•••••••• (guardado)' : 'Pega aquí el token'; ?>">
                        <?php if ($val) : ?><label style="margin-left:8px"><input type="checkbox" name="<?php echo esc_attr(MAXOP_OPCION); ?>[github_token_borrar]" value="1"> Borrar token</label><?php endif; ?>
                    <?php else : ?>
                        <input type="<?php echo esc_attr($def[1] === 'emails' ? 'text' : $def[1]); ?>" id="maxop_<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($val); ?>" class="<?php echo $def[1] === 'emails' ? 'large-text' : 'regular-text'; ?>">
                    <?php endif; ?>
                    <?php if (!empty($def[2])) : ?><p class="description"><?php echo esc_html($def[2]); ?></p><?php endif; ?>
                    </td></tr>
                <?php endforeach; ?>
                </table>
            <?php endforeach; ?>
            <?php submit_button('Guardar datos'); ?>
        </form>
    </div>
    <script>
    jQuery(function ($) {
        $('.maxop-img').on('click', function (e) {
            e.preventDefault();
            const campo = $(this).data('campo');
            const frame = wp.media({ title: 'Elegir imagen', multiple: false, library: { type: 'image' } });
            frame.on('select', function () {
                const a = frame.state().get('selection').first().toJSON();
                $('#' + campo).val(a.id);
                $('#' + campo + '_prev').attr('src', (a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url)).show();
            });
            frame.open();
        });
        $('.maxop-img-quitar').on('click', function (e) {
            e.preventDefault();
            const campo = $(this).data('campo');
            $('#' + campo).val('');
            $('#' + campo + '_prev').hide();
        });
    });
    </script>
    <?php
}

/** Diapositivas de la portada para el sitio (foto vacía => el sitio usa la foto actual). */
function maxop_slides(array $o): array {
    $slides = [];
    for ($i = 1; $i <= 2; $i++) {
        if (empty($o["slide{$i}_titulo"])) continue;
        $img = null;
        if (!empty($o["slide{$i}_imagen"])) {
            $url = wp_get_attachment_image_url((int) $o["slide{$i}_imagen"], 'full');
            if ($url) $img = ['url' => $url, 'alt' => (string) get_post_meta((int) $o["slide{$i}_imagen"], '_wp_attachment_image_alt', true) ?: $o["slide{$i}_titulo"]];
        }
        $slides[] = [
            'titulo' => $o["slide{$i}_titulo"],
            'bajada' => $o["slide{$i}_bajada"] ?? '',
            'imagen' => $img,
            'botonTexto' => $o["slide{$i}_boton_texto"] ?? '',
            'botonUrl' => $o["slide{$i}_boton_url"] ?? '',
        ];
    }
    return $slides;
}

/* =========================================================
 * 3. REST: GET /maxop/v1/ajustes  y  POST /maxop/v1/cotizacion
 * ========================================================= */
add_action('rest_api_init', function () {
    register_rest_route('maxop/v1', '/ajustes', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            $o = get_option(MAXOP_OPCION, []);
            $zona = array_values(array_filter(array_map('trim', explode(',', $o['zona_cobertura'] ?? ''))));
            // Solo datos públicos: el email que recibe el formulario NO se expone.
            return [
                'empresa' => $o['empresa'] ?? '',
                'telefono' => $o['telefono'] ?? '',
                'whatsapp' => $o['whatsapp'] ?? '',
                'email' => $o['email'] ?? '',
                'direccion' => $o['direccion'] ?? '',
                'comuna' => $o['comuna'] ?? '',
                'region' => $o['region'] ?? '',
                'horario' => $o['horario'] ?? '',
                'mapaUrl' => $o['mapa_url'] ?? '',
                'facebook' => $o['facebook'] ?? '',
                'linkedin' => $o['linkedin'] ?? '',
                'instagram' => $o['instagram'] ?? '',
                'aniosExperiencia' => (int) ($o['anios_experiencia'] ?? 0) ?: null,
                'zonaCobertura' => $zona,
                'slides' => maxop_slides($o),
            ];
        },
    ]);

    register_rest_route('maxop/v1', '/cotizacion', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'maxop_cotizacion',
    ]);
});

const MAXOP_EMAILS_COTIZACION = 'gerardo.ojeda.rojas@gmail.com, contacto@maxop.cl';
const MAXOP_EMAIL_REMITENTE = 'contacto@maxop.cl';

/* Guarda el último error de correo para verlo en "Datos de contacto". */
add_action('wp_mail_failed', function ($e) {
    update_option('maxop_ultimo_error_correo', current_time('mysql') . ' · ' . $e->get_error_message(), false);
});
add_action('wp_mail_succeeded', function () {
    update_option('maxop_ultimo_correo_ok', current_time('mysql'), false);
});

function maxop_cotizacion(WP_REST_Request $req) {
    $d = $req->get_json_params() ?: $req->get_body_params();

    // Anti-spam: campo trampa y límite de 5 envíos por hora por IP.
    if (!empty($d['web'])) return ['ok' => true];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $clave = 'maxop_cot_' . md5($ip);
    $n = (int) get_transient($clave);
    if ($n >= 5) return new WP_Error('limite', 'Demasiados envíos, intenta más tarde.', ['status' => 429]);

    $campos = [
        'nombre' => 'Nombre', 'empresa' => 'Empresa', 'email' => 'Email', 'telefono' => 'Teléfono',
        'consumo' => 'Consumo mensual', 'tarifa' => 'Tarifa', 'comuna' => 'Comuna', 'sector' => 'Sector',
        'mensaje' => 'Mensaje', 'pagina' => 'Enviado desde',
    ];
    $v = [];
    foreach ($campos as $k => $l) $v[$k] = sanitize_textarea_field(wp_unslash($d[$k] ?? ''));
    $v['email'] = sanitize_email($v['email']);

    foreach (['nombre', 'empresa', 'telefono', 'consumo', 'comuna'] as $req_k) {
        if ($v[$req_k] === '') return new WP_Error('faltan', 'Faltan campos obligatorios.', ['status' => 400]);
    }
    if (!is_email($v['email'])) return new WP_Error('email', 'Email no válido.', ['status' => 400]);

    // Boleta de luz opcional (Raul, 10 dic): si viene, PDF, JPG o PNG, máx. 5 MB, adjunta al correo.
    $f = $req->get_file_params()['boleta'] ?? null;
    $adjunto = ''; $dir = '';
    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 5 * MB_IN_BYTES) {
        return new WP_Error('boleta', 'La boleta pesa más de 5 MB. Prueba con una foto o un PDF más liviano.', ['status' => 400]);
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return new WP_Error('boleta', 'No pudimos recibir la boleta. Inténtalo de nuevo.', ['status' => 400]);
    }
    $tipos = ['pdf' => 'application/pdf', 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png'];
    $chk = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], $tipos);
    if (empty($chk['ext'])) {
        return new WP_Error('boleta', 'La boleta debe ser PDF, JPG o PNG.', ['status' => 400]);
    }
    $dir = trailingslashit(get_temp_dir()) . 'maxop-' . wp_generate_password(12, false);
    wp_mkdir_p($dir);
    $adjunto = $dir . '/boleta-' . sanitize_file_name($v['empresa'] ?: 'cliente') . '.' . $chk['ext'];
    if (!move_uploaded_file($f['tmp_name'], $adjunto)) {
        return new WP_Error('boleta', 'No pudimos recibir la boleta. Inténtalo de nuevo.', ['status' => 400]);
    }
    }

    $o = get_option(MAXOP_OPCION, []);
    // Si "Datos de contacto" está vacío se usan los correos pedidos por el cliente (9 dic).
    $para = !empty($o['email_formulario']) ? $o['email_formulario'] : (!empty($o['email']) ? $o['email'] : MAXOP_EMAILS_COTIZACION);
    $para = array_values(array_filter(array_map('trim', explode(',', $para)), 'is_email')) ?: explode(', ', MAXOP_EMAILS_COTIZACION);

    // Texto plano (alternativa) y HTML sobrio con una tabla de dos columnas.
    $texto = "Nueva solicitud de cotización desde maxop.cl\n\n";
    $filas = '';
    foreach ($campos as $k => $l) {
        if ($v[$k] === '') continue;
        $texto .= "$l: {$v[$k]}\n";
        $valor = nl2br(esc_html($v[$k]));
        if ($k === 'email') $valor = '<a href="mailto:' . esc_attr($v[$k]) . '" style="color:#008a24">' . esc_html($v[$k]) . '</a>';
        if ($k === 'telefono') $valor = '<a href="tel:' . esc_attr(preg_replace('/[^+\d]/', '', $v[$k])) . '" style="color:#008a24">' . esc_html($v[$k]) . '</a>';
        $filas .= '<tr><td style="padding:8px 12px;border-bottom:1px solid #e6ebe8;color:#5d6b64;width:150px;vertical-align:top">' . esc_html($l) . '</td>'
            . '<td style="padding:8px 12px;border-bottom:1px solid #e6ebe8;color:#1a1f1c">' . $valor . '</td></tr>';
    }
    $cuerpo = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.45;color:#1a1f1c;max-width:560px">'
        . '<div style="padding:14px 0 10px;border-bottom:3px solid #f2622e"><strong style="font-size:18px;color:#00a82d">Maxop</strong>'
        . '<span style="color:#5d6b64"> · Nueva solicitud de cotización</span></div>'
        . '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:14px 0">' . $filas
        . '<tr><td style="padding:8px 12px;border-bottom:1px solid #e6ebe8;color:#5d6b64;width:150px">Boleta de luz</td><td style="padding:8px 12px;border-bottom:1px solid #e6ebe8;color:#1a1f1c">' . ($adjunto ? 'Adjunta a este correo' : 'No adjuntó') . '</td></tr></table>'
        . '<p style="font-size:12px;color:#8a968f;margin:0">Responde este correo para contestarle directamente a ' . esc_html($v['nombre']) . '.</p></div>';
    $alt = function ($m) use ($texto) { $m->AltBody = $texto; };
    add_action('phpmailer_init', $alt);

    $ok = wp_mail(
        $para,
        sprintf('Cotización: %s (%s, %s)', $v['empresa'], $v['comuna'], $v['consumo']),
        $cuerpo,
        [
            // Remitente del propio dominio: lo firman el SPF y el DKIM de maxop.cl y no cae en spam.
            'From: Web Maxop <' . MAXOP_EMAIL_REMITENTE . '>',
            'Reply-To: ' . $v['nombre'] . ' <' . $v['email'] . '>',
            'Content-Type: text/html; charset=UTF-8',
        ],
        $adjunto ? [$adjunto] : []
    );
    remove_action('phpmailer_init', $alt);
    if ($adjunto) { @unlink($adjunto); @rmdir($dir); }
    set_transient($clave, $n + 1, HOUR_IN_SECONDS);

    if (!$ok) return new WP_Error('correo', 'No se pudo enviar el correo.', ['status' => 500]);
    return ['ok' => true];
}

/* =========================================================
 * 3b. Publicación automática: avisa a GitHub para reconstruir maxop.cl
 * ========================================================= */
function maxop_publicar(): void {
    static $hecho = false;
    if ($hecho) return; // una sola vez por guardado
    $token = (get_option(MAXOP_OPCION, [])['github_token'] ?? '');
    if ($token === '') return;
    $hecho = true;
    $r = wp_remote_post('https://api.github.com/repos/' . MAXOP_REPO . '/dispatches', [
        'timeout' => 10,
        'headers' => [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'maxop-headless',
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode(['event_type' => 'wordpress']),
    ]);
    $ok = !is_wp_error($r) && wp_remote_retrieve_response_code($r) === 204;
    set_transient('maxop_publicacion_' . get_current_user_id(), $ok ? 'ok' : 'error', 120);
}

add_action('transition_post_status', function ($nuevo, $viejo, $post) {
    if (!in_array($post->post_type, ['servicio', 'energia', 'post'], true)) return;
    if ($nuevo !== 'publish' && $viejo !== 'publish') return; // borradores no publican
    if (wp_is_post_revision($post) || wp_is_post_autosave($post)) return;
    maxop_publicar();
}, 10, 3);
add_action('update_option_' . MAXOP_OPCION, fn() => maxop_publicar());
add_action('add_option_' . MAXOP_OPCION, fn() => maxop_publicar());

add_action('admin_notices', function () {
    $k = 'maxop_publicacion_' . get_current_user_id();
    $estado = get_transient($k);
    if (!$estado) return;
    delete_transient($k);
    if ($estado === 'ok') {
        echo '<div class="notice notice-success is-dismissible"><p>Publicando los cambios en maxop.cl. Se verán en 2 a 3 minutos.</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>No se pudo avisar a GitHub para publicar los cambios. Revisa el token en <a href="' . esc_url(admin_url('admin.php?page=maxop-contacto')) . '">Datos de contacto</a>.</p></div>';
    }
});

/* =========================================================
 * 4. Modo headless: el "sitio público" de este WP redirige a maxop.cl
 *    (evita contenido duplicado en Google). El panel, el login y la API siguen funcionando.
 * ========================================================= */
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_preview()) return;
    wp_redirect(MAXOP_SITIO . '/', 301);
    exit;
});

// Que WordPress no le pida a Google indexar /admin.
add_filter('wp_robots', fn($r) => array_merge($r, ['noindex' => true, 'nofollow' => true]));

/* =========================================================
 * 5. SEO inicial para Yoast: título SEO, frase clave, meta description,
 *    frases clave relacionadas y sinónimos de cada servicio y artículo.
 *    Se carga una sola vez y SOLO en los campos que estén vacíos,
 *    así nunca pisa lo que se edite a mano en Yoast.
 * ========================================================= */
function maxop_seo_inicial(): array {
    return [
        'generacion-fotovoltaica' => [
            'kw' => 'proyectos fotovoltaicos Región del Maule',
            'titulo' => 'Proyectos fotovoltaicos en la Región del Maule | Maxop',
            'desc' => 'Paneles solares y proyectos Net Billing para agroindustria, industria y comercio en Talca, Curicó y Linares. Diseño, instalación y trámite SEC.',
            'sin' => 'plantas fotovoltaicas Maule, energía solar Talca, instalación de paneles solares Maule',
            'rel' => [
                ['paneles solares para empresas', 'paneles fotovoltaicos industriales, paneles solares agrícolas'],
                ['net billing', 'proyecto net billing, ley de generación distribuida'],
                ['generación solar', 'energía solar fotovoltaica, autoconsumo solar'],
            ],
        ],
        'instalador-certificado-sec-clase-a' => [
            'kw' => 'instalador eléctrico SEC clase A',
            'titulo' => 'Instalador eléctrico SEC Clase A en el Maule | Maxop',
            'desc' => 'Instaladores autorizados SEC Clase A para proyectos en baja y media tensión: diseño, declaración TE1 y TE4 y puesta en servicio en la Región del Maule.',
            'sin' => 'instalador autorizado SEC, electricista clase A Talca, instalador eléctrico Linares',
            'rel' => [
                ['instalaciones eléctricas media tensión', 'proyectos eléctricos baja y media tensión'],
                ['declaración TE1', 'trámite SEC, declaración TE4'],
                ['electricista autorizado SEC', 'electricista certificado, instalador certificado'],
            ],
        ],
        'eficiencia-energetica' => [
            'kw' => 'eficiencia energética para empresas',
            'titulo' => 'Eficiencia energética para empresas en el Maule | Maxop',
            'desc' => 'Auditorías y mejoras de eficiencia energética para agroindustria, industria y comercio: baja tu consumo y tu cuenta de luz en la Región del Maule.',
            'sin' => 'ahorro energético industrial, gestión energética, eficiencia eléctrica',
            'rel' => [
                ['auditoría energética', 'diagnóstico energético, estudio de consumo eléctrico'],
                ['ahorro de energía eléctrica', 'bajar la cuenta de luz, reducir costos de energía'],
                ['reducir consumo eléctrico', 'optimización energética, consumo eficiente'],
            ],
        ],
        'calidad-de-energia' => [
            'kw' => 'calidad de energía eléctrica',
            'titulo' => 'Estudio de calidad de energía eléctrica | Maxop Maule',
            'desc' => 'Medición y análisis de calidad de energía: armónicos, factor de potencia, caídas de voltaje y desbalance en industrias y agroindustrias del Maule.',
            'sin' => 'calidad de suministro eléctrico, analizador de redes, perturbaciones eléctricas',
            'rel' => [
                ['análisis de armónicos', 'distorsión armónica, filtros de armónicos'],
                ['factor de potencia', 'corrección del factor de potencia, banco de condensadores'],
                ['problemas de voltaje', 'caídas de tensión, variaciones de voltaje'],
            ],
        ],
        'sistemas-de-puesta-a-tierra' => [
            'kw' => 'sistemas de puesta a tierra',
            'titulo' => 'Sistemas de puesta a tierra y medición | Maxop Maule',
            'desc' => 'Diseño, construcción y medición de mallas de puesta a tierra según normativa SEC para industria, agroindustria y plantas fotovoltaicas en el Maule.',
            'sin' => 'malla a tierra, tierra de protección, sistema de tierra eléctrico',
            'rel' => [
                ['malla de puesta a tierra', 'construcción de malla a tierra, electrodo de tierra'],
                ['medición de resistividad', 'medición de resistencia de puesta a tierra, telurómetro'],
                ['protección contra rayos', 'pararrayos, protección atmosférica'],
            ],
        ],
        'pruebas-ric-19' => [
            'kw' => 'pruebas RIC 19',
            'titulo' => 'Pruebas RIC 19 y puesta en servicio SEC | Maxop',
            'desc' => 'Ejecutamos las pruebas y mediciones del pliego técnico RIC 19 para la puesta en servicio y declaración SEC de instalaciones eléctricas en el Maule.',
            'sin' => 'RIC N°19, pruebas de puesta en servicio, ensayos eléctricos SEC',
            'rel' => [
                ['pliego técnico RIC 19', 'pliegos técnicos SEC, normativa RIC'],
                ['puesta en servicio instalación eléctrica', 'energización, recepción de instalación eléctrica'],
                ['declaración SEC', 'inscripción SEC, trámite TE1'],
            ],
        ],
        'simulacion-y-verificacion' => [
            'kw' => 'simulación de proyectos fotovoltaicos',
            'titulo' => 'Simulación y verificación de proyectos eléctricos | Maxop',
            'desc' => 'Simulación de generación solar y verificación de proyectos eléctricos y fotovoltaicos antes de invertir: producción, ahorro y retorno para tu empresa.',
            'sin' => 'modelamiento fotovoltaico, simulación PVsyst, evaluación de proyecto solar',
            'rel' => [
                ['estudio de generación solar', 'estimación de producción solar, recurso solar'],
                ['verificación de proyectos eléctricos', 'revisión de proyectos eléctricos, cálculo eléctrico'],
                ['retorno de inversión solar', 'ahorro con paneles solares, rentabilidad fotovoltaica'],
            ],
        ],
        'iluminacion-en-el-trabajo' => [
            'kw' => 'iluminación en el trabajo',
            'titulo' => 'Iluminación en el trabajo DS 594 | Maxop Maule',
            'desc' => 'Medición y diseño de iluminación en lugares de trabajo según DS 594 y recambio LED para bodegas, packing, industrias y comercios de la Región del Maule.',
            'sin' => 'iluminación industrial, niveles de iluminación, estudio lumínico',
            'rel' => [
                ['medición de iluminación DS 594', 'medición de lux, luxómetro'],
                ['iluminación LED industrial', 'recambio LED, iluminación de bodegas'],
                ['iluminación de packing', 'iluminación agroindustrial, iluminación de naves'],
            ],
        ],
        'preguntas-frecuentes-sobre-proyectos-fotovoltaicos' => [
            'kw' => 'preguntas frecuentes proyectos fotovoltaicos',
            'titulo' => 'Proyectos fotovoltaicos: preguntas frecuentes | Maxop',
            'desc' => 'Resolvemos las dudas más comunes sobre paneles solares para empresas: costos, Net Billing, mantención, retorno de inversión y trámites SEC en el Maule.',
            'sin' => 'dudas sobre paneles solares, energía solar preguntas, FAQ fotovoltaica',
            'rel' => [
                ['cuánto cuesta un proyecto fotovoltaico', 'precio paneles solares empresa, costo planta solar'],
                ['net billing en Chile', 'ley 20.571, generación distribuida'],
                ['paneles solares para empresas', 'energía solar para empresas, paneles solares agrícolas'],
            ],
        ],
        'como-saber-si-tengo-problemas-de-voltaje-en-mi-instalacion' => [
            'kw' => 'problemas de voltaje',
            'titulo' => 'Problemas de voltaje: cómo detectarlos | Maxop',
            'desc' => 'Caídas de tensión, equipos que fallan o luces que parpadean: aprende a reconocer problemas de voltaje en tu empresa y cuándo medir la calidad de energía.',
            'sin' => 'bajo voltaje, variaciones de voltaje, fluctuaciones de tensión',
            'rel' => [
                ['caídas de tensión', 'baja tensión en la red, voltaje bajo'],
                ['calidad de energía', 'estudio de calidad de energía, analizador de redes'],
                ['sobretensión', 'picos de voltaje, protección de equipos'],
            ],
        ],
    ];
}

function maxop_cargar_seo(): void {
    $vacio = fn($id, $k) => trim((string) get_post_meta($id, $k, true)) === '';
    foreach (maxop_seo_inicial() as $slug => $s) {
        $posts = get_posts([
            'name' => $slug, 'post_type' => ['servicio', 'post'], 'post_status' => 'any', 'numberposts' => 1,
        ]);
        if (!$posts) continue;
        $id = $posts[0]->ID;
        if ($vacio($id, '_yoast_wpseo_title')) update_post_meta($id, '_yoast_wpseo_title', $s['titulo']);
        if ($vacio($id, '_yoast_wpseo_metadesc')) update_post_meta($id, '_yoast_wpseo_metadesc', $s['desc']);
        if ($vacio($id, '_yoast_wpseo_focuskw')) update_post_meta($id, '_yoast_wpseo_focuskw', $s['kw']);
        // Yoast Premium: frases clave relacionadas y sinónimos (índice 0 = frase principal).
        if ($vacio($id, '_yoast_wpseo_focuskeywords')) {
            $rel = array_map(fn($r) => ['keyword' => $r[0], 'score' => 0], $s['rel']);
            update_post_meta($id, '_yoast_wpseo_focuskeywords', wp_slash(wp_json_encode($rel, JSON_UNESCAPED_UNICODE)));
        }
        if ($vacio($id, '_yoast_wpseo_keywordsynonyms')) {
            $sin = array_merge([$s['sin']], array_map(fn($r) => $r[1], $s['rel']));
            update_post_meta($id, '_yoast_wpseo_keywordsynonyms', wp_slash(wp_json_encode($sin, JSON_UNESCAPED_UNICODE)));
        }
    }
}

add_action('admin_init', function () {
    if (get_option('maxop_seo_cargado') === '1' || !current_user_can('manage_options')) return;
    // Nombre del sitio: WordPress deja "My Blog" o "Mi blog" y Yoast lo muestra en el título.
    if (in_array(get_option('blogname'), ['My Blog', 'Mi blog', 'Mi sitio', ''], true)) update_option('blogname', 'Maxop');
    maxop_cargar_seo();
    update_option('maxop_seo_cargado', '1');
});

/* =========================================================
 * 6. Texto completo de los servicios (servicios-contenido.json).
 *    Se carga una sola vez y solo reemplaza textos cortos (menos de 150 palabras),
 *    así no pisa un servicio que ya se haya redactado a mano.
 * ========================================================= */
add_action('admin_init', function () {
    if (get_option('maxop_contenido_cargado') === '1' || !current_user_can('manage_options')) return;
    $json = @file_get_contents(__DIR__ . '/servicios-contenido.json');
    $textos = $json ? json_decode($json, true) : null;
    if (!is_array($textos)) return;
    foreach ($textos as $slug => $html) {
        $p = get_posts(['name' => $slug, 'post_type' => 'servicio', 'post_status' => 'any', 'numberposts' => 1]);
        if (!$p) continue;
        if (str_word_count(wp_strip_all_tags($p[0]->post_content)) >= 150) continue;
        wp_update_post(['ID' => $p[0]->ID, 'post_content' => wp_slash($html)]);
    }
    update_option('maxop_contenido_cargado', '1');
});

/* =========================================================
 * 7. Energía solar: páginas por sector (Agro, Industria, Comercio) y Net Billing.
 *    Se editan como los servicios y se publican solas al guardar.
 *    El slug "net-billing" se publica en maxop.cl/net-billing/; los demás en /energia-solar/<slug>/.
 * ========================================================= */
add_action('init', function () {
    register_post_type('energia', [
        'labels' => [
            'name' => 'Energía solar', 'singular_name' => 'Página de energía solar', 'add_new' => 'Añadir página',
            'add_new_item' => 'Añadir página de energía solar', 'edit_item' => 'Editar página de energía solar', 'all_items' => 'Todas las páginas',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'energia',
        'menu_icon' => 'dashicons-admin-site-alt3',
        'menu_position' => 6,
        'has_archive' => false,
        'rewrite' => ['slug' => 'energia-solar'],
        'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'],
    ]);
});

add_action('add_meta_boxes', function () {
    add_meta_box('maxop_energia', 'Datos de la página para el sitio', 'maxop_metabox_energia', 'energia', 'normal', 'high');
});

function maxop_metabox_energia(WP_Post $post) {
    wp_nonce_field('maxop_energia', 'maxop_energia_nonce');
    $m = fn($k) => get_post_meta($post->ID, $k, true);
    $icono = $m('maxop_icono') ?: 'sol';
    ?>
    <p><label><strong>Nombre corto</strong> (menú y pie de página, p. ej. "Agro y riego")<br>
        <input type="text" name="maxop_nombre_corto" style="width:100%" value="<?php echo esc_attr($m('maxop_nombre_corto')); ?>"></label></p>
    <p><label><strong>Bajada</strong> (frase bajo el título y en las tarjetas)<br>
        <textarea name="maxop_bajada" rows="2" style="width:100%"><?php echo esc_textarea($m('maxop_bajada')); ?></textarea></label></p>
    <p><label><strong>Beneficios</strong> (uno por línea, se muestran como recuadros con check)<br>
        <textarea name="maxop_beneficios" rows="5" style="width:100%"><?php echo esc_textarea($m('maxop_beneficios')); ?></textarea></label></p>
    <p><label><strong>Ícono</strong><br><select name="maxop_icono">
        <?php foreach (maxop_iconos() as $k => $v) : ?>
            <option value="<?php echo esc_attr($k); ?>" <?php selected($icono, $k); ?>><?php echo esc_html($v); ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <p class="description">La foto es la <strong>Imagen destacada</strong>. El orden en el menú se define en "Atributos &gt; Orden".
    En el texto, las preguntas frecuentes van bajo un título "Preguntas frecuentes", cada pregunta como Encabezado 3 y su respuesta en un párrafo.</p>
    <?php
}

add_action('save_post_energia', function ($post_id) {
    if (!isset($_POST['maxop_energia_nonce']) || !wp_verify_nonce($_POST['maxop_energia_nonce'], 'maxop_energia')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    update_post_meta($post_id, 'maxop_nombre_corto', sanitize_text_field(wp_unslash($_POST['maxop_nombre_corto'] ?? '')));
    update_post_meta($post_id, 'maxop_bajada', sanitize_textarea_field(wp_unslash($_POST['maxop_bajada'] ?? '')));
    update_post_meta($post_id, 'maxop_beneficios', sanitize_textarea_field(wp_unslash($_POST['maxop_beneficios'] ?? '')));
    $icono = sanitize_key($_POST['maxop_icono'] ?? 'sol');
    update_post_meta($post_id, 'maxop_icono', array_key_exists($icono, maxop_iconos()) ? $icono : 'sol');
});

add_action('rest_api_init', function () {
    register_rest_field('energia', 'maxop', [
        'get_callback' => function ($p) {
            $id = $p['id'];
            $ben = array_values(array_filter(array_map('trim', explode("\n", (string) get_post_meta($id, 'maxop_beneficios', true)))));
            return [
                'nombreCorto' => (string) get_post_meta($id, 'maxop_nombre_corto', true),
                'bajada' => (string) get_post_meta($id, 'maxop_bajada', true),
                'beneficios' => $ben,
                'icono' => get_post_meta($id, 'maxop_icono', true) ?: 'sol',
            ];
        },
        'schema' => ['type' => 'object', 'context' => ['view', 'edit']],
    ]);
});

/* Contenido inicial (energia-contenido.json): crea las 4 páginas con su texto y su SEO de Yoast, una sola vez. */
add_action('admin_init', function () {
    if (get_option('maxop_energia_cargado') === '1' || !current_user_can('manage_options')) return;
    $json = @file_get_contents(__DIR__ . '/energia-contenido.json');
    $paginas = $json ? json_decode($json, true) : null;
    if (!is_array($paginas)) return;
    foreach ($paginas as $e) {
        $existe = get_posts(['name' => $e['slug'], 'post_type' => 'energia', 'post_status' => 'any', 'numberposts' => 1]);
        if ($existe) continue;
        $id = wp_insert_post([
            'post_type' => 'energia', 'post_status' => 'publish', 'post_name' => $e['slug'],
            'post_title' => $e['titulo'], 'post_content' => wp_slash($e['contenido']), 'menu_order' => (int) $e['orden'],
        ]);
        if (!$id || is_wp_error($id)) continue;
        update_post_meta($id, 'maxop_nombre_corto', $e['nombreCorto']);
        update_post_meta($id, 'maxop_bajada', $e['bajada']);
        update_post_meta($id, 'maxop_beneficios', implode("\n", $e['beneficios']));
        update_post_meta($id, 'maxop_icono', $e['icono']);
        $s = $e['seo'];
        update_post_meta($id, '_yoast_wpseo_title', $s['titulo']);
        update_post_meta($id, '_yoast_wpseo_metadesc', $s['desc']);
        update_post_meta($id, '_yoast_wpseo_focuskw', $s['kw']);
        $rel = array_map(fn($r) => ['keyword' => $r[0], 'score' => 0], $s['rel']);
        update_post_meta($id, '_yoast_wpseo_focuskeywords', wp_slash(wp_json_encode($rel, JSON_UNESCAPED_UNICODE)));
        $sin = array_merge([$s['sin']], array_map(fn($r) => $r[1], $s['rel']));
        update_post_meta($id, '_yoast_wpseo_keywordsynonyms', wp_slash(wp_json_encode($sin, JSON_UNESCAPED_UNICODE)));
    }
    update_option('maxop_energia_cargado', '1');
});

/* 1.4.2: textos pedidos por el cliente (10 dic) para páginas ya creadas en WP. Se aplica una sola vez. */
add_action('admin_init', function () {
    if (get_option('maxop_fix_textos_1') === '1' || !current_user_can('manage_options')) return;
    $cambios = [
        'Excedentes a otras cuentas de tu mismo RUT' => 'Excedentes a otras cuentas (mismo RUT y distribuidora)',
        'Excedentes para otras cuentas de tu mismo RUT' => 'Excedentes a otras cuentas (mismo RUT y distribuidora)',
        'La instalación toma pocas semanas.' => 'La instalación dependerá de la envergadura de la planta fotovoltaica y si esta será a piso o en techumbre, por lo que se debe evaluar caso a caso.',
    ];
    $de = array_keys($cambios); $a = array_values($cambios);
    foreach (get_posts(['post_type' => ['energia', 'servicio'], 'post_status' => 'any', 'numberposts' => -1]) as $p) {
        $ben = (string) get_post_meta($p->ID, 'maxop_beneficios', true);
        $ben2 = str_replace($de, $a, $ben);
        $txt2 = str_replace($de, $a, $p->post_content);
        if ($ben2 === $ben && $txt2 === $p->post_content) continue;
        if ($ben2 !== $ben) update_post_meta($p->ID, 'maxop_beneficios', $ben2);
        wp_update_post(['ID' => $p->ID, 'post_content' => wp_slash($txt2)]);
    }
    update_option('maxop_fix_textos_1', '1');
});

/* Una sola vez (1.4.7): carga en el panel los textos actuales de la portada. */
add_action('admin_init', function () {
    if (get_option('maxop_slides_init_147') === '1' || !current_user_can('manage_options')) return;
    $o = get_option(MAXOP_OPCION, []);
    $o = array_merge($o, [
        'slide1_titulo' => 'Proyectos fotovoltaicos para la Región del Maule',
        'slide1_bajada' => 'Reduce los costos eléctricos de tu industria, agroindustria o local comercial con proyectos fotovoltaicos de alto rendimiento y a la medida, según el histórico de consumos y considerando ampliaciones futuras.',
        'slide1_imagen' => '',
        'slide1_boton_texto' => 'Ver soluciones solares',
        'slide1_boton_url' => '/energia-solar/',
        'slide2_titulo' => 'Instalaciones eléctricas en baja y media tensión',
        'slide2_bajada' => 'Instaladores certificados SEC Clase A, desde la asesoría hasta la operación y el mantenimiento.',
        'slide2_imagen' => '',
        'slide2_boton_texto' => 'Ver servicios',
        'slide2_boton_url' => '/servicios/',
    ]);
    remove_all_filters('sanitize_option_' . MAXOP_OPCION);
    update_option(MAXOP_OPCION, $o);
    update_option('maxop_slides_init_147', '1');
});
