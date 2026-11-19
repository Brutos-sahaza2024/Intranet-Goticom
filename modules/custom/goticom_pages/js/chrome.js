/**
 * @file
 * En-tête : la cloche des notifications s'ouvre au clic / toucher (en plus du
 * survol) et reste accessible sur mobile, où Gin masque la barre secondaire.
 */
(function (Drupal, drupalSettings, once) {
  const MOBILE_HOME = '.admin-toolbar-control-bar__content';
  const READ_KEPT = 8;

  /**
   * En-tête du menu (« 2 non lues ») et nombre de notifications lues gardées.
   */
  function refreshNotifications() {
    document.querySelectorAll('.block-notification-system .notification-dropdown__content').forEach((panel) => {
      const unread = panel.querySelectorAll('.notification-item:not(.is-read)').length;
      const count = panel.querySelector('.gp-notif-head__count');
      if (count) {
        count.textContent = unread ? Drupal.formatPlural(unread, '1 non lue', '@count non lues') : Drupal.t('Tout est lu');
        count.classList.toggle('is-zero', !unread);
      }
      panel.querySelectorAll('.notification-item.is-read').forEach((item, i) => { item.hidden = i >= READ_KEPT; });
      const counter = panel.closest('.block-notification-system').querySelector('.notification-counter');
      if (counter) {
        counter.textContent = String(unread);
        counter.classList.toggle('gp-count-zero', !unread);
      }
    });
  }

  Drupal.behaviors.goticomChrome = {
    attach(context) {
      once('gp-notif', '.notification-dropdown__trigger', context).forEach((trigger) => {
        const panel = trigger.querySelector('.notification-dropdown__content');
        const icon = trigger.querySelector('.p-relative-notif') || trigger;
        icon.setAttribute('role', 'button');
        icon.setAttribute('tabindex', '0');
        icon.setAttribute('aria-label', Drupal.t('Notifications'));
        icon.setAttribute('aria-expanded', 'false');
        const set = (open) => {
          trigger.classList.toggle('gp-is-open', open);
          icon.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        icon.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          set(!trigger.classList.contains('gp-is-open'));
        });
        icon.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); icon.click(); }
        });
        document.addEventListener('click', (e) => { if (panel && !trigger.contains(e.target)) set(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
      });

      // Icônes au trait (plus légères) et compteur sans parenthèses « (2) » → « 2 ».
      once('gp-header-icons', '.block-private-message-notification-block, .block-notification-system', context).forEach((block) => {
        const swap = () => {
          block.querySelectorAll('i.bi-chat-dots-fill').forEach((i) => i.classList.replace('bi-chat-dots-fill', 'bi-chat-dots'));
          block.querySelectorAll('i.bi-bell-fill').forEach((i) => i.classList.replace('bi-bell-fill', 'bi-bell'));
          block.querySelectorAll('.notification-counter, .private-message-page-link').forEach((c) => {
            const clean = c.textContent.replace(/[()\s]/g, '');
            if (clean !== c.textContent) c.textContent = clean;
            c.classList.toggle('gp-count-zero', clean === '' || clean === '0');
          });
        };
        swap();
        new MutationObserver(() => swap()).observe(block, { childList: true, subtree: true, characterData: true });
      });

      // Notifications : « Lire la suite » marque la notification comme lue
      // avant d'ouvrir le contenu ; en-tête « n non lues » ; seules les 8
      // dernières notifications déjà lues restent affichées.
      once('gp-notif-more', '.notification-item__more', context).forEach((link) => {
        link.addEventListener('click', (e) => {
          const item = link.closest('.notification-item');
          const url = drupalSettings.notificationSystem && drupalSettings.notificationSystem.markAsReadEndpointUrl;
          if (!item || item.classList.contains('is-read') || !url) return;
          const endpoint = url.replace('PROVIDER_ID', item.dataset.notificationProvider).replace('NOTIFICATION_ID', item.dataset.notificationId);
          const request = fetch(endpoint, { credentials: 'same-origin', keepalive: true }).catch(() => {});
          item.classList.add('is-read');
          refreshNotifications();
          // Ctrl / Cmd / clic molette : nouvel onglet, la requête part seule.
          if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
          e.preventDefault();
          const go = () => { window.location.href = link.href; };
          Promise.race([request, new Promise((r) => setTimeout(r, 800))]).then(go, go);
        });
      });
      once('gp-notif-read', '.notification-markasread-trigger', context).forEach((btn) => {
        // Le module marque comme lu en AJAX ; on met à jour l'en-tête ensuite.
        btn.addEventListener('click', (e) => { e.preventDefault(); setTimeout(refreshNotifications, 400); });
      });
      refreshNotifications();

      // Mobile : Gin masque la barre secondaire ; on déplace (sans copier) le
      // bloc de notifications dans la barre mobile, puis on le remet en place.
      once('gp-notif-move', 'body', context).forEach(() => {
        const block = document.querySelector('.block-notification-system');
        const secondary = document.getElementById('toolbar-administration-secondary');
        if (!block || !secondary) return;
        const home = block.parentElement;
        const marker = document.createComment('gp-notif-home');
        home.insertBefore(marker, block);
        const place = () => {
          const target = document.querySelector(MOBILE_HOME);
          const hidden = getComputedStyle(secondary).display === 'none';
          if (hidden && target && block.parentElement !== target) {
            const pm = target.querySelector('.block-private-message-notification-block');
            pm ? target.insertBefore(block, pm.nextSibling) : target.appendChild(block);
            block.classList.add('gp-notif--mobile');
          }
          else if (!hidden && block.parentElement !== home) {
            marker.after(block);
            block.classList.remove('gp-notif--mobile');
          }
        };
        place();
        window.addEventListener('resize', () => { window.clearTimeout(place.t); place.t = window.setTimeout(place, 150); });
      });
    },
  };
})(Drupal, drupalSettings, once);
