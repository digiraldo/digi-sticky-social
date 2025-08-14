<?php
// Añadir menú en el admin
add_action('admin_menu', function() {
    add_menu_page(
        'Digi Sticky Social',
        'Sticky Social',
        'manage_options',
        'digistickysocial',
        'digistickysocial_admin_page',
        'dashicons-share',
        80
    );
});

function digistickysocial_admin_page() {
    // Guardar opciones de personalización
    if (isset($_POST['digistickysocial_save'])) {
        $links = [];
        if (!empty($_POST['digistickysocial_links'])) {
            $links = digistickysocial_normalize_links($_POST['digistickysocial_links']);
        }
        update_option('digistickysocial_links', $links);
        // Guardar opciones de estilo (solo tamaño y animación)
        $style = [
            'size' => isset($_POST['digistickysocial_size']) ? intval($_POST['digistickysocial_size']) : 24,
            'animation' => isset($_POST['digistickysocial_animation']) ? sanitize_text_field($_POST['digistickysocial_animation']) : 'scale',
        ];
        update_option('digistickysocial_style', $style);
        echo '<div class="updated"><p>Enlaces y opciones de estilo guardados.</p></div>';
    }

    // Botón para restaurar valores por defecto
    if (isset($_POST['digistickysocial_restore_style'])) {
        $style = [
            'size' => 24,
            'animation' => 'scale',
        ];
        update_option('digistickysocial_style', $style);
        echo '<div class="updated"><p>Opciones de apariencia restauradas a los valores por defecto.</p></div>';
    }

    $links = get_option('digistickysocial_links');
    if (!is_array($links)) $links = [];
    $style = get_option('digistickysocial_style');
    if (!is_array($style)) {
        $style = [
            'size' => 24,
            'animation' => 'scale',
        ];
    }
    // Opciones generales (posición)
    $position = digistickysocial_get_position();

    // Lista de redes soportadas y su nombre para el CDN
    $icon_list = [
        'whatsapp' => 'WhatsApp',
        'telegram' => 'Telegram',
        'messenger' => 'Facebook Messenger',
        'instagram' => 'Instagram',
        'twitter' => 'Twitter',
        'linkedin' => 'LinkedIn',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'custom' => 'Personalizado'
    ];

    ?>
    <div class="wrap">
        <h1>Digi Sticky Social</h1>
        <nav style="margin-bottom:20px;">
            <button type="button" class="digistickysocial-tab-btn active" onclick="digistickysocialShowTab('general')">General</button>
            <button type="button" class="digistickysocial-tab-btn" onclick="digistickysocialShowTab('redes')">Redes Sociales</button>
            <button type="button" class="digistickysocial-tab-btn" onclick="digistickysocialShowTab('apariencia')">Apariencia</button>
        </nav>
        <form method="post" id="digistickysocial-admin-form">
            <!-- General -->
            <div id="digistickysocial-tab-general" class="digistickysocial-tab" style="display:block;">
                <h2>General</h2>
                <table class="form-table">
                    <tr>
                        <th><label for="digistickysocial_position">Posición del botón</label></th>
                        <td>
                            <select id="digistickysocial_position" name="digistickysocial_position">
                                <option value="right" <?php selected($position, 'right'); ?>>Derecha</option>
                                <option value="left" <?php selected($position, 'left'); ?>>Izquierda</option>
                            </select>
                            <p class="description">Selecciona en qué lado de la pantalla aparecerán los botones.</p>
                        </td>
                    </tr>
                </table>
            </div>
            <!-- Redes Sociales -->
            <div id="digistickysocial-tab-redes" class="digistickysocial-tab" style="display:none;">
                <h2>Redes Sociales</h2>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th>Red</th>
                            <th>URL</th>
                            <th>Color de fondo</th>
                            <th>Color de ícono</th>
                            <th>Etiqueta</th>
                            <th>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="digistickysocial-links-table">
                        <?php foreach ($links as $i => $link): ?>
                        <tr>
                            <td>
                                <select name="digistickysocial_links[<?php echo $i; ?>][icon]" required>
                                    <?php foreach ($icon_list as $key => $label): ?>
                                        <option value="<?php echo esc_attr($key); ?>" <?php selected($link['icon'], $key); ?>><?php echo esc_html($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="url" name="digistickysocial_links[<?php echo $i; ?>][url]" value="<?php echo esc_attr($link['url']); ?>" placeholder="https://..." required /></td>
                            <td><input type="color" name="digistickysocial_links[<?php echo $i; ?>][bg]" value="<?php echo isset($link['bg']) ? esc_attr($link['bg']) : '#0073aa'; ?>" /></td>
                            <td><input type="color" name="digistickysocial_links[<?php echo $i; ?>][color]" value="<?php echo isset($link['color']) ? esc_attr($link['color']) : '#ffffff'; ?>" /></td>
                            <td><input type="text" name="digistickysocial_links[<?php echo $i; ?>][label]" value="<?php echo esc_attr($link['label']); ?>" placeholder="Ej: Escríbenos" /></td>
                            <td><button type="button" onclick="this.closest('tr').remove();">🗑️</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p>
                    <button type="button" onclick="digistickysocialAddRow();">Agregar enlace</button>
                </p>
                <p class="description">Elige la red social y personaliza los colores. Los íconos se obtienen automáticamente.</p>
            </div>
            <!-- Apariencia -->
            <div id="digistickysocial-tab-apariencia" class="digistickysocial-tab" style="display:none;">
                <h2>Apariencia</h2>
                <table class="form-table">
                    <tr>
                        <th><label for="digistickysocial_size">Tamaño de íconos (px)</label></th>
                        <td><input type="number" id="digistickysocial_size" name="digistickysocial_size" value="<?php echo esc_attr($style['size']); ?>" min="16" max="64" /></td>
                    </tr>
                    <tr>
                        <th><label for="digistickysocial_animation">Animación al hover</label></th>
                        <td>
                            <select id="digistickysocial_animation" name="digistickysocial_animation">
                                <option value="scale" <?php selected($style['animation'], 'scale'); ?>>Escalar</option>
                                <option value="rotate" <?php selected($style['animation'], 'rotate'); ?>>Rotar</option>
                                <option value="bounce" <?php selected($style['animation'], 'bounce'); ?>>Rebotar</option>
                            </select>
                            <p class="description">Elige el efecto visual al pasar el mouse sobre los botones.</p>
                        </td>
                    </tr>
                </table>
                <p>
                    <button type="submit" name="digistickysocial_restore_style" class="button-secondary" onclick="return confirm('¿Restaurar valores por defecto de apariencia?');">Restaurar valores por defecto</button>
                </p>
            </div>
            <p>
                <input type="submit" name="digistickysocial_save" class="button-primary" value="Guardar cambios" />
            </p>
        </form>
    </div>
    <style>
        .digistickysocial-tab {margin-bottom:30px;}
        .digistickysocial-tab-btn {margin-right:8px;padding:6px 18px;border-radius:6px;border:1px solid #ccc;background:#f7f7f7;cursor:pointer;}
        .digistickysocial-tab-btn.active {background:#0073aa;color:#fff;}
        .form-table th {width:180px;}
        #digistickysocial-preview {display:inline-block;vertical-align:middle;}
    </style>
    <script>
    // Pestaña activa por defecto
    document.addEventListener('DOMContentLoaded', function() {
        digistickysocialShowTab('general');
    });
    function digistickysocialShowTab(tab) {
        var tabs = document.querySelectorAll('.digistickysocial-tab');
        var btns = document.querySelectorAll('.digistickysocial-tab-btn');
        tabs.forEach(function(t){t.style.display='none';});
        btns.forEach(function(b){b.classList.remove('active');});
        document.getElementById('digistickysocial-tab-'+tab).style.display='block';
        document.querySelector('.digistickysocial-tab-btn[onclick*="'+tab+'"]').classList.add('active');
    }
    function digistickysocialAddRow() {
        var table = document.getElementById('digistickysocial-links-table');
        var idx = table.rows.length;
        var iconOptions = `<?php foreach ($icon_list as $key => $label): ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?>`;
        var row = table.insertRow();
        row.innerHTML =
            '<td><select name="digistickysocial_links['+idx+'][icon]" required>' + iconOptions + '</select></td>' +
            '<td><input type="url" name="digistickysocial_links['+idx+'][url]" placeholder="https://..." required /></td>' +
            '<td><input type="color" name="digistickysocial_links['+idx+'][bg]" value="#0073aa" /></td>' +
            '<td><input type="color" name="digistickysocial_links['+idx+'][color]" value="#ffffff" /></td>' +
            '<td><input type="text" name="digistickysocial_links['+idx+'][label]" placeholder="Ej: Escríbenos" /></td>' +
            '<td><button type="button" onclick="this.closest(\'tr\').remove();">🗑️</button></td>';
    }
    function digistickysocialPreview() {
        var sz = document.getElementById('digistickysocial_size').value;
        var preview = document.getElementById('digistickysocial-preview');
        if (preview && preview.querySelector('span')) {
            preview.querySelector('span').style.fontSize = sz + 'px';
        }
    }
    </script>
    <?php
}
?>
