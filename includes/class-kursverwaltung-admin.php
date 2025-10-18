<?php
/**
 * Admin-Klasse für Backend-Funktionalität
 */

if (!defined('ABSPATH')) {
    exit;
}

class Kursverwaltung_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('admin_post_kursverwaltung_save_kurs', array($this, 'save_kurs'));
        add_action('admin_post_kursverwaltung_delete_kurs', array($this, 'delete_kurs'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Kursverwaltung',
            'Kursverwaltung',
            'manage_options',
            'kursverwaltung',
            array($this, 'render_admin_page'),
            'dashicons-calendar-alt',
            30
        );
    }
    
    public function enqueue_admin_assets($hook) {
        if ($hook !== 'toplevel_page_kursverwaltung') {
            return;
        }
        
        wp_enqueue_style(
            'kursverwaltung-admin-style',
            KURSVERWALTUNG_PLUGIN_URL . 'assets/css/admin-style.css',
            array(),
            KURSVERWALTUNG_VERSION
        );
        
        wp_enqueue_script(
            'kursverwaltung-admin-script',
            KURSVERWALTUNG_PLUGIN_URL . 'assets/js/admin-script.js',
            array('jquery'),
            KURSVERWALTUNG_VERSION,
            true
        );
    }
    
    public function render_admin_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'kursverwaltung';
        
        // Bearbeiten-Modus
        $edit_kurs = null;
        if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
            $edit_id = intval($_GET['edit']);
            $edit_kurs = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_name WHERE id = %d",
                $edit_id
            ));
        }
        
        // Alle Kurse abrufen
        $kurse = $wpdb->get_results(
            "SELECT * FROM $table_name ORDER BY datum ASC, beginn ASC"
        );
        
        ?>
        <div class="wrap">
            <h1>Kursverwaltung</h1>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo esc_html($_GET['success'] === 'saved' ? 'Kurs erfolgreich gespeichert!' : 'Kurs erfolgreich gelöscht!'); ?></p>
                </div>
            <?php endif; ?>
            
            <!-- Formular -->
            <div class="kv-form-section">
                <h2><?php echo $edit_kurs ? 'Kurs bearbeiten' : 'Neuer Kurs'; ?></h2>
                
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="kv-form">
                    <input type="hidden" name="action" value="kursverwaltung_save_kurs">
                    <?php wp_nonce_field('kursverwaltung_save_kurs', 'kursverwaltung_nonce'); ?>
                    
                    <?php if ($edit_kurs): ?>
                        <input type="hidden" name="kurs_id" value="<?php echo esc_attr($edit_kurs->id); ?>">
                    <?php endif; ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="datum">Datum *</label></th>
                            <td>
                                <input type="date" id="datum" name="datum" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->datum) : ''; ?>" 
                                       required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="thema">Thema *</label></th>
                            <td>
                                <input type="text" id="thema" name="thema" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->thema) : ''; ?>" 
                                       required class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="ort">Ort *</label></th>
                            <td>
                                <input type="text" id="ort" name="ort" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->ort) : ''; ?>" 
                                       required class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="beginn">Beginn *</label></th>
                            <td>
                                <input type="time" id="beginn" name="beginn" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->beginn) : ''; ?>" 
                                       required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="ende">Ende *</label></th>
                            <td>
                                <input type="time" id="ende" name="ende" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->ende) : ''; ?>" 
                                       required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="anmeldung_link">Anmeldung-Link</label></th>
                            <td>
                                <input type="url" id="anmeldung_link" name="anmeldung_link" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->anmeldung_link) : ''; ?>" 
                                       class="regular-text" placeholder="https://">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="auftraggeber">Auftraggeber</label></th>
                            <td>
                                <input type="text" id="auftraggeber" name="auftraggeber" 
                                       value="<?php echo $edit_kurs ? esc_attr($edit_kurs->auftraggeber) : ''; ?>" 
                                       class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="oeffentlich">Öffentlich</label></th>
                            <td>
                                <input type="checkbox" id="oeffentlich" name="oeffentlich" value="1"
                                       <?php echo ($edit_kurs && $edit_kurs->oeffentlich) || !$edit_kurs ? 'checked' : ''; ?>>
                                <label for="oeffentlich">Kurs öffentlich anzeigen</label>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php echo $edit_kurs ? 'Aktualisieren' : 'Kurs anlegen'; ?>
                        </button>
                        <?php if ($edit_kurs): ?>
                            <a href="<?php echo admin_url('admin.php?page=kursverwaltung'); ?>" class="button">Abbrechen</a>
                        <?php endif; ?>
                    </p>
                </form>
            </div>
            
            <!-- Kursliste -->
            <div class="kv-list-section">
                <h2>Alle Kurse</h2>
                
                <?php if (empty($kurse)): ?>
                    <p>Noch keine Kurse vorhanden.</p>
                <?php else: ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Datum</th>
                                <th>Thema</th>
                                <th>Ort</th>
                                <th>Zeit</th>
                                <th>Öffentlich</th>
                                <th>Auftraggeber</th>
                                <th>Aktionen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kurse as $kurs): 
                                $ist_vergangen = strtotime($kurs->datum) < strtotime('today');
                                $row_class = $ist_vergangen ? 'kv-vergangen' : '';
                            ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td><?php echo esc_html(date_i18n('d.m.Y', strtotime($kurs->datum))); ?></td>
                                    <td><?php echo esc_html($kurs->thema); ?></td>
                                    <td><?php echo esc_html($kurs->ort); ?></td>
                                    <td><?php echo esc_html(substr($kurs->beginn, 0, 5) . ' - ' . substr($kurs->ende, 0, 5)); ?></td>
                                    <td><?php echo $kurs->oeffentlich ? '✓' : '✗'; ?></td>
                                    <td><?php echo esc_html($kurs->auftraggeber); ?></td>
                                    <td>
                                        <a href="<?php echo admin_url('admin.php?page=kursverwaltung&edit=' . $kurs->id); ?>" 
                                           class="button button-small">Bearbeiten</a>
                                        
                                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" 
                                              style="display:inline;" class="kv-delete-form">
                                            <input type="hidden" name="action" value="kursverwaltung_delete_kurs">
                                            <input type="hidden" name="kurs_id" value="<?php echo esc_attr($kurs->id); ?>">
                                            <?php wp_nonce_field('kursverwaltung_delete_kurs', 'kursverwaltung_nonce'); ?>
                                            <button type="submit" class="button button-small button-link-delete kv-delete-btn">
                                                Löschen
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    public function save_kurs() {
        // Nonce und Berechtigung prüfen
        if (!isset($_POST['kursverwaltung_nonce']) || 
            !wp_verify_nonce($_POST['kursverwaltung_nonce'], 'kursverwaltung_save_kurs')) {
            wp_die('Sicherheitsprüfung fehlgeschlagen');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'kursverwaltung';
        
        $data = array(
            'datum' => sanitize_text_field($_POST['datum']),
            'thema' => sanitize_text_field($_POST['thema']),
            'ort' => sanitize_text_field($_POST['ort']),
            'beginn' => sanitize_text_field($_POST['beginn']),
            'ende' => sanitize_text_field($_POST['ende']),
            'anmeldung_link' => esc_url_raw($_POST['anmeldung_link']),
            'oeffentlich' => isset($_POST['oeffentlich']) ? 1 : 0,
            'auftraggeber' => sanitize_text_field($_POST['auftraggeber'])
        );
        
        $format = array('%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s');
        
        if (isset($_POST['kurs_id']) && !empty($_POST['kurs_id'])) {
            // Update
            $wpdb->update(
                $table_name,
                $data,
                array('id' => intval($_POST['kurs_id'])),
                $format,
                array('%d')
            );
        } else {
            // Insert
            $wpdb->insert($table_name, $data, $format);
        }
        
        wp_redirect(admin_url('admin.php?page=kursverwaltung&success=saved'));
        exit;
    }
    
    public function delete_kurs() {
        // Nonce und Berechtigung prüfen
        if (!isset($_POST['kursverwaltung_nonce']) || 
            !wp_verify_nonce($_POST['kursverwaltung_nonce'], 'kursverwaltung_delete_kurs')) {
            wp_die('Sicherheitsprüfung fehlgeschlagen');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'kursverwaltung';
        
        $kurs_id = intval($_POST['kurs_id']);
        $wpdb->delete($table_name, array('id' => $kurs_id), array('%d'));
        
        wp_redirect(admin_url('admin.php?page=kursverwaltung&success=deleted'));
        exit;
    }
}