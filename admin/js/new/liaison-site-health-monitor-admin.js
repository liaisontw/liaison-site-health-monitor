/**
 * New Site Health Monitor admin interactions.
 */
(function ($) {
    'use strict';

    $(function () {
        $('.shm-new-ui').on('click', '.shm-toggle-stack', function () {
            var $button = $(this);
            var targetId = $button.attr('aria-controls');
            var $panel = $('#' + targetId);
            var expanded = $button.attr('aria-expanded') === 'true';

            $button.attr('aria-expanded', expanded ? 'false' : 'true');
            $panel.prop('hidden', expanded);
            $button.text(expanded ? 'View' : 'Hide');
        });
    });
})(jQuery);
