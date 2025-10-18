<?php
/**
 * Uninstall-Routine für Kursverwaltung
 * Wird ausgeführt, wenn das Plugin deinstalliert wird
 */

// Prüfen, ob dies ein legitimer Uninstall-Aufruf ist
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Tabelle löschen
$table_name = $wpdb->prefix . 'kursverwaltung';
$wpdb->query("DROP TABLE IF EXISTS $table_name");

// Erstellte Seite löschen
$page_id = get_option('kursverwaltung_page_id');
if ($page_id) {
    wp_delete_post($page_id, true);
}

// Optionen löschen
delete_option('kursverwaltung_version');
delete_option('kursverwaltung_page_id');

// Transients löschen (falls vorhanden)
delete_transient('kursverwaltung_kurse');