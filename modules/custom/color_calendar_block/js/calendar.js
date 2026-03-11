(function (Drupal, once) {
  Drupal.behaviors.colorCalendar = {
    attach(context) {

      once('color-calendar', '#color-calendar', context).forEach((container) => {

        const eventsList = container
          .closest('.color-calendar-wrapper')
          ?.querySelector('.calendar-events-list');

        const siteLang = document.documentElement.lang;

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
              month: item.field_start_date_1
            }));

            /** Options de base */
            const calendarOptions = {
              container: container,
              theme: 'glass',
              calendarSize: 'large',
              eventBulletMode: 'multiple',
              eventsData: events,

              onSelectedDateChange: (date, eventsForDate) => {
                renderEventsList(eventsForDate, date);
              },
            };

            /** Ajout uniquement si FR */
            if (siteLang === 'fr') {
              calendarOptions.customWeekdayValues = ["Sam", "Lun", "Mar", "Mer", "Jeu", "Ven", "Dim"];
              calendarOptions.customMonthValues = [
                "Janvier", "Février", "Mars", "Avril", "Mai", "Juin",
                "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"
              ];
            }

            new Calendar(calendarOptions);

            function renderEventsList(events, selectedDate) {
              eventsList.innerHTML = '';

              if (!events || events.length === 0) {
                return;
              }

              const selected = new Date(selectedDate);

              const day = selected.getDate();
              const month = selected
                .toLocaleDateString(siteLang === 'fr' ? 'fr-FR' : 'en-EN', { month: 'short' })
                .toUpperCase()
                .replace(/\./g, '')
                .slice(0, 3);

              events.forEach(event => {
                const li = document.createElement('li');
                li.classList.add('calendar-event');

                li.innerHTML = `
                  <a href="${event.url}" class="event-card">
                    <div class="event-date">
                      <span class="day">${day}</span>
                      <span class="month">${month}</span>
                    </div>

                    <div class="event-content">
                      <h3 class="event-title">${event.name}</h3>

                      ${(event.location || event.address) ? `
                        <div class="event-meta">
                          ${event.location || ''}
                          ${event.address ? ' – ' + event.address : ''}
                        </div>
                      ` : ''}
                    </div>
                  </a>
                `;

                eventsList.appendChild(li);
              });
            }
          })
          .catch(error => {
            console.error('Color Calendar API error:', error);
          });
      });
    }
  };
})(Drupal, once);
