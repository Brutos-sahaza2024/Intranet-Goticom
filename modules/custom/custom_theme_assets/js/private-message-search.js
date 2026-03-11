(function ($,Drupal, once) {

  Drupal.behaviors.privateMessageSearch = {
    attach: function (context) {

      once('pm-search', '#userSearchInput', context).forEach(input => {

        input.addEventListener('keyup', function () {

          const value = input.value.toLowerCase();
          const threads = document.querySelectorAll('.private-message-thread.private-message-thread-inbox');

          threads.forEach(thread => {
            // Vérifie tous les articles à l'intérieur du thread
            const articles = thread.querySelectorAll('.private-message-recipients article');
            let match = false;

            articles.forEach(article => {
              if (article.textContent.toLowerCase().includes(value)) {
                match = true;
              }
            });

            // Si aucun article ne correspond → cacher tout le thread
            thread.style.display = match ? '' : 'none';
          });

        });

      });
    }
  };
   
})(jQuery,Drupal, once);
