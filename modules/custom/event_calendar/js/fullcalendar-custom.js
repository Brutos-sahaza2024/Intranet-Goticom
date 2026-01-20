(function (Drupal, $) {
    Drupal.behaviors.eventCalendarCustom = {
        attach: function (context, settings) {
     const observer = new MutationObserver(() => {
            if ($('.fc-daygrid-event-harness.fc-daygrid-event-harness-abs').length) {
                    console.log("✅ Élément détecté !");
                    observer.disconnect(); // On arrête d'observer
                }
            });

            // Observer tout le corps du document (ou une zone spécifique)
            observer.observe(document.body, { childList: true, subtree: true });
            $('.fc-daygrid-day-frame').each(function() {
                if ($(this).find('.fc-daygrid-event-harness').length) {
                $(this).addClass('_active');
                }
            });
        }
    };
})(Drupal, jQuery);