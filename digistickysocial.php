<?php
/*
Plugin Name: Digi Sticky Social
Plugin URI: https://github.com/digiraldo/digi-sticky-social
Description: Plugin avanzado para WordPress que permite agregar un botón flotante y personalizable en el lateral del sitio, con enlaces directos y configurables a redes sociales y apps de mensajería. Incluye panel de administración, selección de íconos SVG desde CDN, personalización de colores, tamaño, animaciones y etiquetas, compatible y responsive.
Version: 0.1
Author: DiGiraldo
Author URI: https://github.com/digiraldo
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: digistickysocial
Domain Path: /languages
*/

if (!defined('ABSPATH')) exit;

// Cargar estilos
function digistickysocial_enqueue_styles() {
    wp_enqueue_style(
        'digistickysocial-style',
        plugin_dir_url(__FILE__) . 'assets/css/sticky-social.css'
    );
}
add_action('wp_enqueue_scripts', 'digistickysocial_enqueue_styles');

// Guardar posición desde el panel de administración
if (is_admin() && isset($_POST['digistickysocial_save'])) {
    if (isset($_POST['digistickysocial_position'])) {
        update_option('digistickysocial_position', $_POST['digistickysocial_position'] === 'left' ? 'left' : 'right');
    }
}

// Obtener posición desde opciones
function digistickysocial_get_position() {
    $pos = get_option('digistickysocial_position');
    return ($pos === 'left') ? 'left' : 'right';
}

// Incluir panel de administración
if (is_admin()) {
    require_once plugin_dir_path(__FILE__) . 'admin.php';
}

// Normaliza y filtra los enlaces antes de guardarlos
function digistickysocial_normalize_links($links) {
    $normalized = [];
    foreach ($links as $link) {
        if (!empty($link['url']) && !empty($link['icon'])) {
            $normalized[] = [
                'name'  => isset($link['name']) ? sanitize_text_field($link['name']) : '',
                'url'   => esc_url_raw($link['url']),
                'icon'  => sanitize_text_field($link['icon']),
                'label' => isset($link['label']) ? sanitize_text_field($link['label']) : '',
                'bg'    => isset($link['bg']) ? sanitize_hex_color($link['bg']) : '#0073aa',
                'color' => isset($link['color']) ? sanitize_hex_color($link['color']) : '#ffffff',
            ];
        }
    }
    return $normalized;
}

// Obtener enlaces desde opciones, asegurando estructura consistente
function digistickysocial_get_social_links() {
    $links = get_option('digistickysocial_links');
    if (!is_array($links) || empty($links)) {
        // Valores por defecto si no hay enlaces guardados
        $links = [
            [
                'name' => 'WhatsApp',
                'url' => 'https://wa.me/521234567890',
                'icon' => '💬',
                'label' => 'WhatsApp',
            ],
            [
                'name' => 'Telegram',
                'url' => 'https://t.me/usuario',
                'icon' => '📨',
                'label' => 'Telegram',
            ],
            [
                'name' => 'Custom',
                'url' => 'https://miweb.com/contacto',
                'icon' => '🌟',
                'label' => 'Contacto Web',
            ],
        ];
    }
    return digistickysocial_normalize_links($links);
}

function digistickysocial_get_svg_icon($icon, $color, $size) {
    if ($icon === 'custom') return '';
    $svg_url = 'https://cdn.jsdelivr.net/npm/simple-icons@v11/icons/' . strtolower($icon) . '.svg';
    $svg = @file_get_contents($svg_url);
    if ($svg) {
        // Reemplaza todos los atributos fill por el color elegido
        $svg = preg_replace('/fill="[^"]*"/i', 'fill="' . esc_attr($color) . '"', $svg);
        // Si no tiene fill, lo agrega al path principal
        if (!preg_match('/fill="/i', $svg)) {
            $svg = preg_replace('/<path/i', '<path fill="' . esc_attr($color) . '"', $svg);
        }
        // Ajusta el tamaño del SVG
        $svg = preg_replace('/<svg([^>]*)>/i', '<svg$1 width="' . intval($size) . '" height="' . intval($size) . '">', $svg);
        return $svg;
    }
    return '';
}

// Mostrar botones de redes sociales en frontend
function digistickysocial_render_sticky_button() {
    $position = digistickysocial_get_position();
    $position_class = $position === 'left' ? 'digistickysocial-left' : 'digistickysocial-right';
    $links = digistickysocial_get_social_links();
    $style = get_option('digistickysocial_style');
    $icon_size = isset($style['size']) ? intval($style['size']) : 48;
    $btn_size = $icon_size + 16; // Espacio extra para padding visual
    $animation = isset($style['animation']) ? $style['animation'] : 'scale';
    $anim_class = 'digistickysocial-anim-' . $animation;
    echo '<div class="digistickysocial-sticky ' . esc_attr($position_class) . '">';
    foreach ($links as $link) {
        $icon = $link['icon'];
        $bg = isset($link['bg']) ? $link['bg'] : '#0073aa';
        $color = isset($link['color']) ? $link['color'] : '#ffffff';
        echo '<a href="' . esc_url($link['url']) . '" target="_blank" rel="noopener" title="' . esc_attr($link['label']) . '" class="digistickysocial-btn ' . esc_attr($anim_class) . '" data-size style="background:' . esc_attr($bg) . ';--digistickysocial-size:' . $btn_size . 'px;">';
        echo '<span class="digistickysocial-icon">';
        if ($icon !== 'custom') {
            echo digistickysocial_get_svg_icon($icon, $color, $icon_size);
        } else {
            echo '<span style="color:' . esc_attr($color) . ';font-size:' . intval($icon_size) . 'px;">🌐</span>';
        }
        echo '</span>';
        echo '<span class="digistickysocial-label">' . esc_html($link['label']) . '</span>';
        echo '</a>';
    }
    echo '</div>';
}
add_action('wp_footer', 'digistickysocial_render_sticky_button');
