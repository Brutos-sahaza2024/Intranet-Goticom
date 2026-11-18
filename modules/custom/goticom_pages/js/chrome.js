/**
 * @file
 * En-tête : la cloche des notifications s'ouvre au clic / toucher (en plus du
 * survol) et reste accessible sur mobile, où Gin masque la barre secondaire.
 */
(function (Drupal, once) {
  const MOBILE_HOME = '.admin-toolbar-control-bar__content';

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
})(Drupal, once);
