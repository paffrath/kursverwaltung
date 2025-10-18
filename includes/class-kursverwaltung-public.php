<?php
/**
 * Public-Klasse für Frontend-Funktionalität
 */

if (!defined('ABSPATH')) {
    exit;
}

class Kursverwaltung_Public {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('wp_ajax_kursverwaltung_load_more', array($this, 'ajax_load_more'));
        add_action('wp_ajax_nopriv_kursverwaltung_load_more', array($this, 'ajax_load_more'));
    }
    
    public function enqueue_public_assets() {
        if (is_page('kurse') || has_shortcode(get_post_field('post_content', get_the_ID()), 'kursverwaltung_kurse')) {
            wp_enqueue_style(
                'kursverwaltung-public-style',
                KURSVERWALTUNG_PLUGIN_URL . 'assets/css/public-style.css',
                array(),
                KURSVERWALTUNG_VERSION
            );
            
            wp_enqueue_script(
                'kursverwaltung-public-script',
                KURSVERWALTUNG_PLUGIN_URL . 'assets/js/public-script.js',
                array('jquery'),
                KURSVERWALTUNG_VERSION,
                true
            );
            
            wp_localize_script('kursverwaltung-public-script', 'kursverwaltungAjax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('kursverwaltung_load_more')
            ));
        }
    }
    
    public function render_kurse() {
        $kurse = $this->get_kurse(0, 10);
        
        ob_start();
        ?>
        <div class="kursverwaltung-container">
            <div class="kursverwaltung-liste" id="kursverwaltung-liste">
                <?php 
                if (!empty($kurse)) {
                    foreach ($kurse as $kurs) {
                        $this->render_kurs_card($kurs);
                    }
                } else {
                    echo '<p class="kv-no-kurse">Aktuell sind keine Kurse verfügbar.</p>';
                }
                ?>
            </div>
            
            <?php if (count($kurse) >= 10): ?>
                <div class="kv-load-more-container">
                    <button id="kv-load-more-btn" class="kv-load-more-btn" data-offset="10">
                        Weitere Kurse laden
                    </button>
                    <div class="kv-loader" style="display:none;">
                        <span class="kv-spinner"></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function render_kurs_card($kurs) {
        $datum = new DateTime($kurs->datum);
        $wochentag = $this->get_german_weekday($datum->format('N'));
        $datum_formatted = $wochentag . ', ' . $datum->format('d.m.Y');
        $beginn = substr($kurs->beginn, 0, 5);
        $ende = substr($kurs->ende, 0, 5);
        ?>
        <div class="kv-kurs-card">
            <div class="kv-kurs-datum">
                <div class="kv-datum-tag"><?php echo $datum->format('d'); ?></div>
                <div class="kv-datum-monat"><?php echo $this->get_german_month($datum->format('n')); ?></div>
                <div class="kv-datum-jahr"><?php echo $datum->format('Y'); ?></div>
            </div>
            
            <div class="kv-kurs-content">
                <h3 class="kv-kurs-thema"><?php echo esc_html($kurs->thema); ?></h3>
                
                <div class="kv-kurs-details">
                    <div class="kv-detail-item">
                        <span class="kv-detail-icon">📅</span>
                        <span class="kv-detail-text"><?php echo esc_html($datum_formatted); ?></span>
                    </div>
                    
                    <div class="kv-detail-item">
                        <span class="kv-detail-icon">🕐</span>
                        <span class="kv-detail-text"><?php echo esc_html($beginn . ' - ' . $ende . ' Uhr'); ?></span>
                    </div>
                    
                    <div class="kv-detail-item">
                        <span class="kv-detail-icon">📍</span>
                        <span class="kv-detail-text"><?php echo esc_html($kurs->ort); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($kurs->anmeldung_link)): ?>
                    <div class="kv-kurs-anmeldung">
                        <a href="<?php echo esc_url($kurs->anmeldung_link); ?>" 
                           class="kv-anmeldung-link" 
                           target="_blank" 
                           rel="noopener noreferrer">
                            Zur Anmeldung →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    private function get_kurse($offset = 0, $limit = 10) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'kursverwaltung';
        
        $heute = current_time('Y-m-d');
        
        $kurse = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name 
            WHERE oeffentlich = 1 AND datum >= %s 
            ORDER BY datum ASC, beginn ASC 
            LIMIT %d OFFSET %d",
            $heute,
            $limit,
            $offset
        ));
        
        return $kurse;
    }
    
    public function ajax_load_more() {
        check_ajax_referer('kursverwaltung_load_more', 'nonce');
        
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        $kurse = $this->get_kurse($offset, 10);
        
        if (empty($kurse)) {
            wp_send_json_success(array(
                'html' => '',
                'has_more' => false
            ));
        }
        
        ob_start();
        foreach ($kurse as $kurs) {
            $this->render_kurs_card($kurs);
        }
        $html = ob_get_clean();
        
        wp_send_json_success(array(
            'html' => $html,
            'has_more' => count($kurse) >= 10
        ));
    }
    
    private function get_german_weekday($day_number) {
        $weekdays = array(
            1 => 'Montag',
            2 => 'Dienstag',
            3 => 'Mittwoch',
            4 => 'Donnerstag',
            5 => 'Freitag',
            6 => 'Samstag',
            7 => 'Sonntag'
        );
        return $weekdays[$day_number];
    }
    
    private function get_german_month($month_number) {
        $months = array(
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mär',
            4 => 'Apr',
            5 => 'Mai',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Aug',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Dez'
        );
        return $months[intval($month_number)];
    }
}