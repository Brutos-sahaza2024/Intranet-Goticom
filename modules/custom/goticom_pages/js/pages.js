/**
 * @file
 * Listes : envoi automatique des filtres, bascule grille / liste (mémorisée).
 */
(function (Drupal, once) {
  const KEY = 'gp-view';
  const read = () => { try { return window.localStorage.getItem(KEY); } catch (e) { return null; } };
  const write = (v) => { try { window.localStorage.setItem(KEY, v); } catch (e) { /* stockage indisponible */ } };

  Drupal.behaviors.goticomPages = {
    attach(context) {
      once('gp-autosubmit', '[data-gp-autosubmit]', context).forEach((select) => {
        select.addEventListener('change', () => select.form.requestSubmit ? select.form.requestSubmit() : select.form.submit());
      });
      // « Ajouter à mon agenda » : fichier .ics généré dans le navigateur.
      once('gp-ics', '[data-gp-ics]', context).forEach((button) => {
        button.addEventListener('click', () => {
          const d = button.dataset;
          const esc = (v) => String(v || '').replace(/([,;\\])/g, '\\$1').replace(/\n/g, '\\n');
          const ics = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//GOTICOM//Intranet//FR', 'BEGIN:VEVENT',
            `UID:${d.start}-${encodeURIComponent(d.url)}@goticom`,
            `DTSTAMP:${new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+/, '')}`,
            `DTSTART:${d.start}`, `DTEND:${d.end}`,
            `SUMMARY:${esc(d.title)}`, `LOCATION:${esc(d.place)}`, `URL:${d.url}`,
            'END:VEVENT', 'END:VCALENDAR',
          ].join('\r\n');
          const link = document.createElement('a');
          link.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar;charset=utf-8' }));
          link.download = (d.title || 'evenement').replace(/[^\w\-]+/g, '_').slice(0, 60) + '.ics';
          document.body.appendChild(link);
          link.click();
          link.remove();
          button.classList.add('is-done');
        });
      });
      // Sondage (affichage seulement) : un en-tête numéroté par question.
      once('gp-poll', '.gp-pollform form', context).forEach((form) => {
        const top = [...form.querySelectorAll('.form-item, fieldset')].filter((el) => {
          const parent = el.parentElement.closest('.form-item, fieldset');
          return !parent || !form.contains(parent);
        }).filter((el) => !el.closest('.form-actions') && el.type !== 'hidden' && el.offsetParent !== null);
        top.forEach((el, index) => {
          el.classList.add('gp-q');
          // En-tête visible : numéro + intitulé (l'original reste pour les
          // lecteurs d'écran, masqué visuellement).
          const source = el.querySelector(':scope > legend')
            || el.querySelector(':scope > label, :scope > .form-item__label')
            || el.querySelector('thead th:not(.select-all)');
          const head = document.createElement('div');
          head.className = 'gp-q__head';
          head.setAttribute('aria-hidden', 'true');
          const num = document.createElement('span');
          num.className = 'gp-q__num';
          num.textContent = index + 1;
          const title = document.createElement('span');
          title.className = 'gp-q__title';
          title.textContent = source ? source.textContent.replace(/\s+/g, ' ').trim() : '';
          if (source && (source.querySelector('.form-required, .js-form-required') || source.classList.contains('form-required') || source.classList.contains('js-form-required'))) {
            title.classList.add('is-required');
          }
          head.append(num, title);
          el.prepend(head);
          if (source) {
            // Tableau : seul le texte du titre est masqué, la case « tout
            // cocher » de l'en-tête reste visible.
            source.classList.add(source.tagName === 'TH' ? 'gp-th-title' : 'visually-hidden');
          }
        });
      });
      once('gp-list', '[data-gp-list]', context).forEach((list) => {
        const cards = list.querySelector('[data-gp-cards]');
        const buttons = list.querySelectorAll('[data-gp-view]');
        const apply = (mode) => {
          if (cards) {
            cards.classList.toggle('is-list', mode === 'list');
          }
          buttons.forEach((b) => {
            const on = b.dataset.gpView === mode;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
          });
        };
        apply(read() === 'list' ? 'list' : 'grid');
        buttons.forEach((b) => b.addEventListener('click', () => { write(b.dataset.gpView); apply(b.dataset.gpView); }));
      });
    },
  };
})(Drupal, once);
