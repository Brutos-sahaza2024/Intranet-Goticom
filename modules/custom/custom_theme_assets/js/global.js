(function (Drupal, once, $) {
  'use strict';

  Drupal.behaviors.globalThemeFixes = {
    attach: function (context) {
      
      /* ===============================
       *  Bloc membres cliquable
       * =============================== */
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
      
      /* ===============================
       *  Icône "send" → submit Drupal
       * =============================== */
      once('send-message-click', '.icon-send-messsage', context)
        .forEach(function (icon) {
          // Click souris
          icon.addEventListener('click', function () {
            const submitBtn = document.querySelector('#gin-sticky-edit-submit');

            if (submitBtn) {
              submitBtn.dispatchEvent(
                new MouseEvent('click', { bubbles: true })
              );
            }
          });

          // Accessibilité clavier
          icon.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              icon.click();
            }
          });
      });

      /**
       * close notification
       */
      once('fade-messages', '.messages-list__item', context).forEach((message) => {

        // Disparaît automatiquement après 5 secondes
        setTimeout(() => {
          message.style.opacity = '0';
          message.style.transform = 'translateX(120%)';
        }, 5000);

        // Bouton "Masquer"
        const closeBtn = message.querySelector('.js-message-button-hide');
        if (closeBtn) {
          closeBtn.addEventListener('click', function(e) {
            e.preventDefault(); // Empêche toute action par défaut
            e.stopPropagation(); // Empêche le click de remonter

            message.style.opacity = '0';
            message.style.transform = 'translateX(120%)';
          });
        }

      });


      /* ===============================
      * CLICK THREAD → OPEN CHAT
      * =============================== */

      once('pm-click', $('.private-message-thread-inbox', context)).forEach(function (element) {

        $(element).on('click', function () {

          let boitefortwouser = $('#block-gin-custom-content');
          let boitedereception = $('#block-gin-custom-boitedereceptiondeprivatemessage');

          if (boitefortwouser.length) {
            boitefortwouser.addClass('showblock-mobil');
          }

          if (boitedereception.length) {
            boitedereception.removeClass('showblock-mobil');
          }

        });

      });


      /* ===============================
      * CLICK BACK → RETURN TO LIST
      * =============================== */

      once('pm-click-back', $('.back-to-boitedereceptiondeprivatemessage', context)).forEach(function (element) {

        $(element).on('click', function () {

          let boitefortwouser = $('#block-gin-custom-content');
          let boitedereception = $('#block-gin-custom-boitedereceptiondeprivatemessage');

          console.log('back button clicked');

          if (boitefortwouser.length) {
            boitefortwouser.removeClass('showblock-mobil');
          }

          if (boitedereception.length) {
            boitedereception.addClass('showblock-mobil');
          }

        });

      });
      
      once('pmToolbarClone', 'body', context).forEach(function () {

        let block = $('.block-private-message-notification-block');

        if (block.length) {

          let clone = block.clone();

          $('.admin-toolbar-control-bar__content').append(clone);

        }

      });
    }
  };

})(Drupal, once, jQuery);
