/**
 * Resin Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Confirm bulk regeneration
        $('input[name="submit"][value="Regenerate All Markdown Files"]').on('click', function(e) {
            if (!confirm('Are you sure you want to regenerate all markdown files? This may take a while for large sites.')) {
                e.preventDefault();
                return false;
            }
        });

        // Auto-dismiss notices after 5 seconds
        setTimeout(function() {
            $('.notice.is-dismissible').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    });

})(jQuery);
