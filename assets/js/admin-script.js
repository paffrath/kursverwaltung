/**
 * Admin JavaScript für Kursverwaltung
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        // Bestätigung beim Löschen
        $('.kv-delete-form').on('submit', function(e) {
            var confirmed = confirm('Möchten Sie diesen Kurs wirklich löschen? Diese Aktion kann nicht rückgängig gemacht werden.');
            
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
        });
        
        // Erfolgs-Nachrichten automatisch ausblenden
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut();
        }, 3000);
        
    });
    
})(jQuery);