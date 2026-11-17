(function (Drupal, once, drupalSettings) {
  Drupal.behaviors.colorCalendar = {
    attach(context) {

      once('color-calendar', '#color-calendar', context).forEach((container) => {

        const eventsList = container
          .closest('.color-calendar-wrapper')
          ?.querySelector('.calendar-events-list');

        const siteLang = document.documentElement.lang;
        const eventTypes = (drupalSettings.colorCalendar || {}).eventTypes || {};

        fetch('/api/v1/evenements?_format=json', {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        })
          .then(response => response.json())
          .then(data => {

            const events = data.map(item => ({
              name: item.title,
              start: item.field_start_date,
              end: item.field_end_date,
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

            new Calendar(calendarOptions);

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
          });
      });
    }
  };
})(Drupal, once, window.drupalSettings || {});
