(function (Drupal, once, $) {
  'use strict';

  Drupal.behaviors.globalThemeFixes = {
    attach: function (context) {
      // Rendre le bloc cliquable
      once('members-image-template', '.members-image-template', context)
        .forEach(function (element) {

          $(element).on('click', function (e) {

            // Si clic déjà sur un lien <a>, on ne force pas
            if ($(e.target).closest('a').length) {
              return;
            }

            var link = $(this).find('a').attr('href');
            if (link) {
              window.location.href = link;
            }
          });

        });
    }
  };

})(Drupal, once, jQuery);
