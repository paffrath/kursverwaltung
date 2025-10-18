<?php
/**
 * Plugin Name: Kursverwaltung
 * Plugin URI: https://github.com/paffrath/kursverwaltung
 * Description: Verwaltung von Erste-Hilfe-Kursen mit öffentlicher Anzeige und Backend-Verwaltung
 * Version: 1.0.0
 * Author: Benjamin Paffrath
 * Author URI: https://github.com/paffrath
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: kursverwaltung
 * GitHub Plugin URI: paffrath/kursverwaltung
 */

// Direkten Zugriff verhindern
if (!defined('ABSPATH')) {
    exit;
}

// Plugin-Konstanten definieren
define('KURSVERWALTUNG_VERSION', '1.0.0');
define('KURSVERWALTUNG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KURSVERWALTUNG_PLUGIN_URL', plugin_dir_url(__FILE__));

// Aktivierungs-Hook
register_activation_hook(__FILE__, 'kursverwaltung_activate');

function kursverwaltung_activate() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'kursverwaltung';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        datum date NOT NULL,
        thema varchar(255) NOT NULL,
        ort varchar(255) NOT NULL,
        beginn time NOT NULL,
        ende time NOT NULL,
        anmeldung_link varchar(500) DEFAULT '',
        oeffentlich tinyint(1) DEFAULT 1,
        auftraggeber varchar(255) DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY datum (datum),
        KEY oeffentlich (oeffentlich)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Seite für öffentliche Ansicht erstellen
    $page_check = get_page_by_path('kurse');
    
    if (!$page_check) {
        $page_id = wp_insert_post(array(
            'post_title'    => 'Kurse',
            'post_content'  => '[kursverwaltung_kurse]',
            'post_status'   => 'publish',
            'post_type'     => 'page',
            'post_name'     => 'kurse'
        ));
        
        update_option('kursverwaltung_page_id', $page_id);
    }
    
    // Version speichern
    add_option('kursverwaltung_version', KURSVERWALTUNG_VERSION);
}

// Includes laden
require_once KURSVERWALTUNG_PLUGIN_DIR . 'includes/class-kursverwaltung-admin.php';
require_once KURSVERWALTUNG_PLUGIN_DIR . 'includes/class-kursverwaltung-public.php';

// Plugin initialisieren
function kursverwaltung_init() {
    new Kursverwaltung_Admin();
    new Kursverwaltung_Public();
}
add_action('plugins_loaded', 'kursverwaltung_init');

// Shortcode registrieren
function kursverwaltung_shortcode() {
    $public = new Kursverwaltung_Public();
    return $public->render_kurse();
}
add_shortcode('kursverwaltung_kurse', 'kursverwaltung_shortcode');