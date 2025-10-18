/**
 * Public JavaScript für Kursverwaltung - Infinite Scroll
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        var isLoading = false;
        
        // Load More Button Click
        $('#kv-load-more-btn').on('click', function() {
            if (isLoading) return;
            
            var $button = $(this);
            var $loader = $('.kv-loader');
            var offset = parseInt($button.data('offset'));
            
            isLoading = true;
            $button.prop('disabled', true).hide();
            $loader.show();
            
            $.ajax({
                url: kursverwaltungAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'kursverwaltung_load_more',
                    nonce: kursverwaltungAjax.nonce,
                    offset: offset
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('#kursverwaltung-liste').append(response.data.html);
                        
                        var newOffset = offset + 10;
                        $button.data('offset', newOffset);
                        
                        // Animation für neue Karten
                        $('.kv-kurs-card').slice(-10).css('opacity', '0').animate({
                            opacity: 1
                        }, 400);
                        
                        if (response.data.has_more) {
                            $button.prop('disabled', false).show();
                        } else {
                            $button.remove();
                            $loader.html('<p style="color: #777;">Alle verfügbaren Kurse wurden geladen.</p>').show();
                        }
                    } else {
                        $button.remove();
                        $loader.html('<p style="color: #777;">Keine weiteren Kurse verfügbar.</p>').show();
                    }
                },
                error: function() {
                    alert('Fehler beim Laden der Kurse. Bitte versuchen Sie es erneut.');
                    $button.prop('disabled', false).show();
                },
                complete: function() {
                    $loader.hide();
                    isLoading = false;
                }
            });
        });
        
    });
    
})(jQuery);