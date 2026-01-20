(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.globalThemeFixes = {
    attach(context) {
      once('members-image-template', '.members-image-template', context)
        .forEach((element) => {
          element.addEventListener('click', (e) => {
            if (e.target.closest('a')) return;

            const link = element.querySelector('a')?.getAttribute('href');
            if (link) {
              window.location.href = link;
            }
          });
        });
    }
  };

})(Drupal, once);
