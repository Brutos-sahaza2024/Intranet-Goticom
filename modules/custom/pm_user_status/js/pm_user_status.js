(function (Drupal, once, drupalSettings) {

  Drupal.behaviors.pmUserStatus = {
    attach(context) {

      once('pm-user-status', 'body', context).forEach(() => {

        /* ==========================
         * URLs
         * ========================== */
        const settings = drupalSettings.pmUserStatus || {};
        const baseUrl = drupalSettings.path.baseUrl;
        const pingUrl = baseUrl + 'pm-user-status/ping';
        const activeUsersUrl = baseUrl + 'pm-user-status/active-users';
        const typingUrl = baseUrl + 'pm-user-status/typing';
        const threadUserUid = settings.threadUserUid;  // UID du destinataire
        const currentUid = drupalSettings.user.uid; // UID de l’utilisateur connecté

        /* ==========================
         * UI UPDATE
         * ========================== */
        const updateUI = (users) => {
          document.querySelectorAll('.user-status[data-user-id]').forEach(el => {
            const uid = parseInt(el.dataset.userId, 10);
            const user = users.find(u => u.uid === uid);
            // Online / Offline
            el.classList.toggle('online', !!user);
            el.classList.toggle('offline', !user);
            //add bull to write
            const ensureTypingBubble = (thread, messageContainer) => {
              let bubble = thread.querySelector('.chat-bubble');

              if (!bubble) {
                bubble = document.createElement('div');
                bubble.className = 'chat-bubble';
                bubble.innerHTML = `
                  <div class="typing">
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                  </div>
                `;
                messageContainer.after(bubble);
              }

              return bubble;
            };

            const thread = el.closest('.private-message-thread.private-message-thread-inbox');
            if (!thread) return;

            // Aperçu : champ « message » (éditeur) ou ancien champ « field_message ».
            const messageContainer = thread.querySelector(
              '.contextual-region .field.field--name-field-message .field__item, ' +
              '.contextual-region .field.field--name-message'
            );
            if (!messageContainer) return;

            ensureTypingBubble(thread, messageContainer);

            // Typing → seulement si user tape pour moi
            if (user && user.is_typing == 1 && user.typing_to_uid == currentUid) {
              el.classList.add('typing');  
            } else {
              el.classList.remove('typing');
            }
          });
        };

        /* ==========================
         * FETCH ACTIVE USERS
         * ========================== */
        const fetchActiveUsers = async () => {
          try {
            const res = await fetch(activeUsersUrl, {
              credentials: 'same-origin'
            });
            const data = await res.json();
            updateUI(data.users || []);
          } catch (e) {
            console.error('Active users fetch error', e);
          }
        };

        /* ==========================
         * PING USER
         * ========================== */
        const ping = async () => {
          try {
            await fetch(pingUrl, { credentials: 'same-origin' });
          } catch (e) {}
        };

        /* ==========================
         * TYPING DETECTION
         * ========================== */
        // Tout le formulaire : la saisie peut venir du textarea ou de l'éditeur
        // CKEditor (zone éditable), dont les événements « input » remontent.
        const chatInput = document.querySelector('.private-message-form.gin--has-sticky-form-actions');

        let typingTimeout = null;
        let typingState = 0;

        if (chatInput) {

          const sendTyping = (status) => {
            if (typingState === status) return;
            typingState = status;
            fetch(`${typingUrl}?status=${status}&to_uid=${threadUserUid}`, {
              credentials: 'same-origin'
            }).catch(() => {});
          };

          chatInput.addEventListener('input', () => {
            sendTyping(1); // commence à taper
   
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => {
              sendTyping(0); // stop typing après inactivité
            }, 500);
          });

          chatInput.addEventListener('focusout', () => {
            sendTyping(0);
          });
        }

        /* ==========================
         * INIT
         * ========================== */
        ping();
        fetchActiveUsers();

        setInterval(() => {
          ping();
          fetchActiveUsers();
        }, 10000);

      });
    }
  };

})(Drupal, once, drupalSettings);
