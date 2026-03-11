(function (Drupal, once,  drupalSettings) {

  Drupal.behaviors.readStatusCheck = {
    attach: function (context, settings) {

      if (!drupalSettings.threadId) {
        return;
      }

      const threadId = drupalSettings.threadId;
      const baseUrl = drupalSettings.path.baseUrl;
      // On initialise l'ID actif avec celui de la page au départ
      let activeThreadId = drupalSettings.threadId;
      // On utilise once() pour éviter d'attacher l'événement plusieurs fois au clic
      
      /*
       * 1️⃣ CLICK → UPDATE STATUS
       */
      const threads = once('pm-click', '.private-message-thread', context);

      threads.forEach(function (element) {
        element.addEventListener('click', function () {
          //const threadId = this.getAttribute('data-thread-id'); // Assurez-vous d'avoir cet attribut
          const statusElement = this.querySelector('.user-status');
          const idUserSender = statusElement ? statusElement.getAttribute('data-user-id') : null;
          if (idUserSender == null) return;
          // 2. Envoi des données POST vers votre contrôleur
          fetch(drupalSettings.path.baseUrl + 'pm-update-state', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              // Drupal requiert souvent un jeton CSRF pour les requêtes POST
              'X-CSRF-Token': Drupal.url('session/token')
            },
            body: JSON.stringify({
              id_user_sender: idUserSender,
            })
          })
          .then(response => response.json())
          .then(data => {
  
          })
        });
      });
   

      /*
       * 3️⃣ INBOX CHECK (LIST THREADS)
       */
      once('pm-read-check', context.querySelectorAll('.private-message-thread'))
        .forEach(function (element) {

          let threadId = element.getAttribute('data-thread-id');
          let statusElement = element.querySelector('.user-status');
          if (!threadId) return;

          function checkReadStatus() {

            fetch(baseUrl + 'pm-check-read/' + threadId)
              .then(response => response.json())
              .then(data => { 
                if (data.role === 'sender') {
      
                  if (data.is_read == 1) {
                    element.classList.add('see-for-receiver');     // ✔✔ vert
                  } else {
                    element.classList.add('not-see-for-receiver'); // ✔✔ gris
                  }
                }
                if (data.role === 'receiver') {

                  if (data.is_read == 1) {
                    element.classList.remove('see-for-receiver'); // message non lu
                  } else {
                    element.classList.add('not-see-for-receiver');
                  }

                }
              });

          }

          checkReadStatus();
          setInterval(checkReadStatus, 5000);

      });

      /*
       * 3️⃣ INBOX CHECK THREADS
       */
      once('pm-read-check-thread-messages', context.querySelectorAll('.private-message-thread-messages'))
        .forEach(function (element) {
          function getThreadIdFromUrl() {
            const parts = window.location.pathname.split('/');
            return parts[parts.length - 1];
          }
          let threadId = getThreadIdFromUrl();
          let threadUsers = element.querySelector('.pm-thread-users');
          if (!threadId) return;

          function checkReadStatus() {

            fetch(baseUrl + 'pm-check-read/' + threadId)
              .then(response => response.json())
              .then(data => { 

                if (data.role === 'sender') {
      
                  if (data.is_read == 1) {
                    element.classList.add('see-for-receiver');     // ✔✔ vert
                  } else {
                    element.classList.add('not-see-for-receiver'); // ✔✔ gris
                  }
                }
                if (data.role === 'receiver') {

                  if (data.is_read == 1) {
                    element.classList.remove('see-for-receiver');// message non lu
                  } else {
                    element.classList.add('not-see-for-receiver'); 
                  }

                }

              });

          }

          checkReadStatus();
          setInterval(checkReadStatus, 5000);

      });

      /*
      * 4️⃣ TYPING DETECTION (PROPER DRUPAL WAY)
      */

      once('pm-typing',
        context.querySelectorAll(
          '.private-message-form.gin--has-sticky-form-actions ' +
          '.form-textarea.form-element--type-textarea.form-element--api-textarea'
        )
      ).forEach(function (chatInput) {

        let typingTimeout = null;
        let typingState = 0;

        const pmThreadUser = document.querySelector(
          '.pm-thread-header .pm-thread-users'
        );

        const idUserSender = pmThreadUser
          ? pmThreadUser.getAttribute('data-id-membre')
          : null;
        if (idUserSender == null) return;

        const sendTypingRead = (status) => {

          if (typingState === status) return;
          typingState = status;

          fetch(drupalSettings.path.baseUrl + 'pm-update-state', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': drupalSettings.csrfToken
            },
            body: JSON.stringify({
              thread_id: drupalSettings.threadId,
              id_user_sender: idUserSender,
              is_typing: status
            })
          }).catch(() => {});
        };

        chatInput.addEventListener('input', () => {

          sendTypingRead(1);

          clearTimeout(typingTimeout);

          typingTimeout = setTimeout(() => {
            sendTypingRead(0);
          }, 1000);

        });

        chatInput.addEventListener('blur', () => {
          sendTypingRead(0);
        });

      });
    }
  };

})(Drupal, once,  drupalSettings);
