/**
 * @file
 * Messagerie (affichage seulement, maquettes « messages vides » et
 * « conversation ») : en-tête « Mes conversations » avec compteur, états
 * vides illustrés. Aucun comportement n'est ajouté ni modifié.
 */
(function (Drupal, once) {
  const illustration = () => {
    const art = document.createElement('span');
    art.className = 'gp-pm-art';
    art.setAttribute('aria-hidden', 'true');
    art.innerHTML = '<i class="fa-solid fa-comment-dots"></i><i class="fa-solid fa-comment"></i>';
    return art;
  };
  const empty = (title, text, extra) => {
    const box = document.createElement('div');
    box.className = 'gp-pm-empty' + (extra ? ' ' + extra : '');
    const h = document.createElement('p');
    h.className = 'gp-pm-empty__title';
    h.textContent = title;
    const p = document.createElement('p');
    p.className = 'gp-pm-empty__text';
    p.textContent = text;
    box.append(illustration(), h, p);
    return box;
  };

  // Initiales colorées pour les comptes sans photo (image par défaut).
  const initials = (root) => {
    root.querySelectorAll('img[src*="default_images"]:not([data-gp-ini])').forEach((img) => {
      img.dataset.gpIni = '1';
      const scope = img.closest('.user-home, .profile, .private-message-thread-inbox, .user-and-created') || img.parentElement;
      const name = (scope.querySelector('._user-infos')?.textContent || img.alt.replace(/^Profile picture for user\s*/i, '')).replace(/\s+/g, ' ').trim();
      const parts = name.split(/[\s._-]+/).filter(Boolean);
      const ini = ((parts[0] || '?')[0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
      let hash = 0;
      for (const ch of name) { hash = (hash * 31 + ch.charCodeAt(0)) % 360; }
      const span = document.createElement('span');
      span.className = 'gp-pm-ini';
      span.style.setProperty('--gp-h', hash);
      span.setAttribute('aria-hidden', 'true');
      span.textContent = ini;
      img.style.display = 'none';
      img.insertAdjacentElement('afterend', span);
    });
  };
  // Heures courtes : « 18:01 » aujourd'hui, « Hier », sinon « 17/11 ».
  // Le texte complet reste dans l'infobulle.
  const shortTimes = (root) => {
    const now = new Date();
    const day = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    // Fil de discussion : « 06/11 · 14:59 » (comme la page de référence).
    root.querySelectorAll('.pm-thread-messages time[datetime]:not([data-gp-short])').forEach((t) => {
      const d = new Date(t.getAttribute('datetime'));
      if (Number.isNaN(d.getTime())) return;
      t.dataset.gpShort = '1';
      t.title = t.title || t.textContent.trim();
      const pad = (n) => String(n).padStart(2, '0');
      t.textContent = `${pad(d.getDate())}/${pad(d.getMonth() + 1)} · ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    });
    root.querySelectorAll('.private-message-thread-inbox time[datetime]:not([data-gp-short])').forEach((t) => {
      const d = new Date(t.getAttribute('datetime'));
      if (Number.isNaN(d.getTime())) return;
      t.dataset.gpShort = '1';
      t.title = t.title || t.textContent.trim();
      const diff = Math.round((day(now) - day(d)) / 86400000);
      const pad = (n) => String(n).padStart(2, '0');
      t.textContent = diff === 0 ? `${pad(d.getHours())}:${pad(d.getMinutes())}` : diff === 1 ? 'Hier' : `${pad(d.getDate())}/${pad(d.getMonth() + 1)}`;
    });
  };

  Drupal.behaviors.goticomMessages = {
    attach(context) {
      const root = context.querySelector ? context : document;
      initials(root);
      shortTimes(root);
      // Colonne de gauche : titre + nombre de conversations, état vide.
      once('gp-pm-inbox', '.block-private-message-inbox-block', context).forEach((block) => {
        const head = document.createElement('div');
        head.className = 'gp-pm-head';
        head.innerHTML = '<span class="gp-pm-head__title">Mes conversations</span><span class="gp-pm-head__count">0</span>';
        block.prepend(head);
        const count = head.querySelector('.gp-pm-head__count');
        let emptyBox = null;
        const update = () => {
          const n = block.querySelectorAll('.private-message-thread-inbox').length;
          // Ne réécrire que si la valeur change (sinon l'observateur boucle).
          if (count.textContent !== String(n)) {
            count.textContent = n;
          }
          const list = block.querySelector('.private-message-thread--full-container') || block;
          if (!n && !emptyBox) {
            emptyBox = empty('Aucune conversation', 'Vous n’avez pas encore de conversation privée. Démarrez une nouvelle discussion ou contactez un membre de l’intranet.');
            block.classList.add('gp-pm-is-empty');
            list.appendChild(emptyBox);
          }
          else if (n && emptyBox) {
            emptyBox.remove();
            emptyBox = null;
            block.classList.remove('gp-pm-is-empty');
          }
        };
        update();
        // Seule la liste est observée (pas l'en-tête ni l'état vide ajoutés ici).
        const list = block.querySelector('.private-message-thread--full-container');
        if (list) {
          new MutationObserver((records) => {
            if (records.some((r) => ![...r.addedNodes, ...r.removedNodes].every((n) => n.nodeType === 1 && n.classList.contains('gp-pm-empty')))) {
              update();
            }
          }).observe(list, { childList: true, subtree: true });
        }
      });

      // Conversation affichée à droite : repérée par son numéro dans la liste,
      // y compris après le rechargement AJAX de la liste (le module de
      // messagerie y retire la classe « active-thread »).
      once('gp-pm-current', '.block-private-message-inbox-block', context).forEach((block) => {
        const mark = () => {
          const open = document.querySelector('#private-message-page .private-message-thread[data-thread-id]');
          const id = open ? open.getAttribute('data-thread-id') : null;
          block.querySelectorAll('.private-message-thread-inbox').forEach((t) => {
            const on = !!id && t.getAttribute('data-thread-id') === id;
            if (t.classList.contains('gp-pm-current') !== on) {
              t.classList.toggle('gp-pm-current', on);
            }
          });
        };
        mark();
        new MutationObserver((records) => {
          if (records.some((r) => r.type === 'childList')) mark();
        }).observe(block, { childList: true, subtree: true });
        const page = document.getElementById('private-message-page');
        if (page) {
          new MutationObserver(mark).observe(page, { childList: true, subtree: false });
        }
      });

      // Fil : afficher les derniers messages (en bas) à l'ouverture et quand
      // un message arrive, sauf si la personne lit plus haut.
      once('gp-pm-scroll', '.gp-pm .pm-thread-messages', context).forEach((box) => {
        const toBottom = () => { box.scrollTop = box.scrollHeight; };
        let stick = true;
        box.addEventListener('scroll', () => { stick = box.scrollHeight - box.scrollTop - box.clientHeight < 80; });
        toBottom();
        setTimeout(toBottom, 600);
        new MutationObserver(() => { if (stick) toBottom(); }).observe(box, { childList: true, subtree: true });
      });

      // Colonne de droite : aucune conversation ouverte.
      // Uniquement sur la boîte de réception (jamais sur « Démarrer une
      // conversation » ni sur un formulaire).
      once('gp-pm-main', '.gp-pm--inbox .block-system-main-block', context).forEach((main) => {
        if (!main.querySelector('.pm-thread, form')) {
          main.classList.add('gp-pm-noselect');
          main.appendChild(empty('Aucune conversation sélectionnée', 'Choisissez une conversation dans la liste de gauche pour voir les messages ou en démarrer une nouvelle.', 'gp-pm-empty--large'));
        }
      });
    },
  };
})(Drupal, once);
