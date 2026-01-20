(function (Drupal, $) {
    Drupal.behaviors.eventCalendar = {
        attach: function (context, settings) {
            const calendarEl = document.getElementById('event-calendar');
            if (!calendarEl) return;
            // obtenier la langue du site
            const userLang = document.documentElement.lang || 'fr';
            // Charger FullCalendar
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: userLang,
                events: '/intranet/event-calendar/events/json',
                eventMouseEnter: function(info) {
                },
                eventDidMount: function(info) {
                    $(info.el).closest('.fc-daygrid-day-frame').addClass('_active');
                },
                headerToolbar: {
                    left: 'title',
                    center: '',
                    right: 'prev,next today'
                },
                /*footerToolbar: {
                    left: '',
                    center: '',
                    right: 'prevYear,nextYear'
                },*/
                progressiveEventRendering: false,
                eventColor: 'rgb(57, 95, 140)',
                nowIndicator: true,
                contentHeight: 'auto',
                businessHours: {
                    daysOfWeek: [1, 2, 3, 4, 5], // Monday - Thursday

                    startTime: '08:00', // a start time (10am in this example)
                    endTime: '18:00', // an end time (6pm in this example)
                },
                selectable: true,
                eventBorderColor: 'rgb(57, 95, 140)',
                dayMaxEventRows: true,
                views: {
                    dayGrid: {
                        dayMaxEventRows: 1
                    },
                    week: {
                        dayMaEventColumn: 3
                    },
                    day: {
                        dayMaxEventColumn: 1
                    }
                }
            });
            calendar.render();
        }
    };
})(Drupal, jQuery);
