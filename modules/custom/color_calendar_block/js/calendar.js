(function (Drupal, once, drupalSettings) {

  const pad = (n) => String(n).padStart(2, '0');
  // Valeur d'un champ datetime-local (heure locale) : AAAA-MM-JJTHH:MM.
  const localValue = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;

  /**
   * Formulaire « Nouvel événement » affiché sous le calendrier au clic sur
   * une date : début et fin pré-remplis (9 h – 17 h), puis redirection vers
   * la création d'événement avec ces dates (?start=…&end=…).
   */
  function buildCreatePanel(container, createUrl, lang) {
    const wrapper = container.closest('.color-calendar-wrapper') || container.parentNode;
    const panel = document.createElement('form');
    panel.className = 'cc-create';
    panel.hidden = true;
    panel.noValidate = true;
    panel.setAttribute('aria-labelledby', 'cc-create-title');
    panel.innerHTML = `
      <div class="cc-create__head">
        <span class="cc-create__ico" aria-hidden="true"><i class="bi bi-calendar-plus"></i></span>
        <div class="cc-create__titles">
          <p class="cc-create__title" id="cc-create-title">${Drupal.t('Nouvel événement')}</p>
          <p class="cc-create__day"></p>
        </div>
        <button type="button" class="cc-create__close" aria-label="${Drupal.t('Fermer')}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
      </div>
      <div class="cc-create__fields">
        <label class="cc-create__field"><span>${Drupal.t('Début')}</span><input type="datetime-local" name="start" required></label>
        <label class="cc-create__field"><span>${Drupal.t('Fin')}</span><input type="datetime-local" name="end" required></label>
      </div>
      <p class="cc-create__error" role="alert" aria-live="polite"></p>
      <div class="cc-create__actions">
        <button type="button" class="cc-create__cancel">${Drupal.t('Annuler')}</button>
        <button type="submit" class="cc-create__go">${Drupal.t('Créer l’événement')} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>`;
    const list = wrapper.querySelector('.calendar-events');
    list ? wrapper.insertBefore(panel, list) : wrapper.appendChild(panel);

    const start = panel.querySelector('[name=start]');
    const end = panel.querySelector('[name=end]');
    const error = panel.querySelector('.cc-create__error');
    const day = panel.querySelector('.cc-create__day');
    const close = () => { panel.hidden = true; error.textContent = ''; };

    start.addEventListener('change', () => {
      // Fin recalée si elle précède le nouveau début.
      if (start.value && (!end.value || end.value < start.value)) {
        const d = new Date(start.value);
        d.setHours(d.getHours() + 1);
        end.value = localValue(d);
      }
    });
    panel.querySelector('.cc-create__close').addEventListener('click', close);
    panel.querySelector('.cc-create__cancel').addEventListener('click', close);
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    panel.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!start.value || !end.value) {
        error.textContent = Drupal.t('Indiquez la date de début et la date de fin.');
        (start.value ? end : start).focus();
        return;
      }
      if (end.value < start.value) {
        error.textContent = Drupal.t('La fin doit être après le début.');
        end.focus();
        return;
      }
      const url = new URL(createUrl, window.location.origin);
      url.searchParams.set('start', start.value);
      url.searchParams.set('end', end.value);
      window.location.href = url.toString();
    });

    return {
      open(date) {
        const d = new Date(date);
        const from = new Date(d.getFullYear(), d.getMonth(), d.getDate(), 9, 0);
        const to = new Date(d.getFullYear(), d.getMonth(), d.getDate(), 17, 0);
        start.value = localValue(from);
        end.value = localValue(to);
        error.textContent = '';
        day.textContent = d.toLocaleDateString(lang === 'fr' ? 'fr-FR' : 'en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        panel.hidden = false;
        start.focus({ preventScroll: true });
        panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      },
    };
  }

  Drupal.behaviors.colorCalendar = {
    attach(context) {

      once('color-calendar', '#color-calendar', context).forEach((container) => {

        const eventsList = container
          .closest('.color-calendar-wrapper')
          ?.querySelector('.calendar-events-list');

        const siteLang = document.documentElement.lang;
        const settings = drupalSettings.colorCalendar || {};
        const eventTypes = settings.eventTypes || {};
        const apiUrl = settings.apiUrl || '/api/v1/evenements?_format=json';

        // Les dates de l'API sont en UTC sans « Z » (format de stockage
        // Drupal) : sans correction, le navigateur les lit comme heure locale
        // (décalage de 3 h à Madagascar, voire mauvais jour près de minuit).
        const utc = (value) => (value && !/(Z|[+-]\d\d:?\d\d)$/.test(value) ? value + 'Z' : value);

        fetch(apiUrl, {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        })
          .then(response => response.json())
          .then(data => {

            const events = data.map(item => ({
              name: item.title,
              start: utc(item.field_start_date),
              end: utc(item.field_end_date || item.field_start_date),
              url: item.view_node,
              location: item.field_place_name,
              address: item.field_address,
              day: item.field_start_date_2,
              month: item.field_start_date_1,
              type: eventTypes[item.field_categorie] || ''
            }));

            /** Options de base */
            const calendarOptions = {
              container: container,
              theme: 'glass',
              calendarSize: 'large',
              eventBulletMode: 'multiple',
              eventsData: events,
              startWeekday: 1,

              onSelectedDateChange: (date, eventsForDate) => {
                renderEventsList(eventsForDate, date);
                // Clic de l'utilisateur (pas l'affichage initial) : formulaire
                // de création si le compte peut créer un événement.
                if (ready && createPanel) {
                  createPanel.open(date);
                }
              },
            };

            /** Ajout uniquement si FR */
            if (siteLang === 'fr') {
              // Ordre attendu par color-calendar : dimanche en premier.
              calendarOptions.customWeekdayValues = ["Dim", "Lun", "Mar", "Mer", "Jeu", "Ven", "Sam"];
              calendarOptions.customMonthValues = [
                "Janvier", "Février", "Mars", "Avril", "Mai", "Juin",
                "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"
              ];
            }

            let ready = false;
            const createPanel = settings.canCreate && settings.createUrl ? buildCreatePanel(container, settings.createUrl, siteLang) : null;
            new Calendar(calendarOptions);
            setTimeout(() => { ready = true; }, 0);

            function shortMonth(date) {
              return date
                .toLocaleDateString(siteLang === 'fr' ? 'fr-FR' : 'en-EN', { month: 'short' })
                .toUpperCase()
                .replace(/\./g, '')
                .slice(0, 4);
            }

            function el(tag, className, text) {
              const node = document.createElement(tag);
              if (className) node.className = className;
              if (text) node.textContent = text;
              return node;
            }

            // Carte d'événement : pastille de date, titre sur une ligne,
            // type d'événement (ou lieu) en petites capitales.
            function eventCard(event, label) {
              const start = new Date(event.start);
              const li = el('li', 'calendar-event');
              const link = el('a', 'event-card');
              link.href = event.url;

              const date = el('div', 'event-date');
              date.appendChild(el('span', 'day', String(start.getDate()).padStart(2, '0')));
              date.appendChild(el('span', 'month', shortMonth(start)));

              const content = el('div', 'event-content');
              if (label) content.appendChild(el('span', 'event-label', label));
              const title = el('h3', 'event-title', event.name);
              title.title = event.name;
              content.appendChild(title);
              const meta = event.type || event.location || '';
              if (meta) content.appendChild(el('div', 'event-meta', meta));

              link.appendChild(date);
              link.appendChild(content);
              li.appendChild(link);
              return li;
            }

            // Prochain événement à partir d'une date.
            function nextEvent(from) {
              const time = from.getTime();
              return events
                .filter(e => new Date(e.end || e.start).getTime() >= time)
                .sort((a, b) => new Date(a.start) - new Date(b.start))[0];
            }

            function renderEventsList(eventsForDate, selectedDate) {
              eventsList.innerHTML = '';
              if (eventsForDate && eventsForDate.length) {
                eventsForDate.forEach(event => eventsList.appendChild(eventCard(event)));
                return;
              }
              const day = new Date(selectedDate || Date.now());
              day.setHours(0, 0, 0, 0);
              const next = nextEvent(day);
              if (next) {
                eventsList.appendChild(eventCard(next, Drupal.t('Prochain événement')));
              }
            }

            // Affichage initial : événements du jour, sinon le prochain.
            const today = new Date();
            const todays = events.filter(e => {
              const s = new Date(e.start); s.setHours(0, 0, 0, 0);
              const f = new Date(e.end || e.start); f.setHours(23, 59, 59, 999);
              return s <= today && today <= f;
            });
            renderEventsList(todays, today);
          })
          .catch(error => {
            console.error('Color Calendar API error:', error);
            if (eventsList) {
              eventsList.innerHTML = '';
              const li = document.createElement('li');
              li.className = 'calendar-error';
              li.textContent = Drupal.t('Les événements n’ont pas pu être chargés. Réessayez plus tard.');
              eventsList.appendChild(li);
            }
          });
      });
    }
  };
})(Drupal, once, window.drupalSettings || {});
