/**
 * @file
 * Page d'accueil : bouton « partager » (copie le lien de la page) et
 * pagination des cartes sans rechargement (repli : lien classique + ancre).
 */
(function (Drupal, once) {
  Drupal.behaviors.goticomHome = {
    attach(context) {
      once('gc-share', '[data-gc-share]', context).forEach((button) => {
        button.addEventListener('click', () => {
          const url = window.location.origin + '/';
          const done = () => {
            button.classList.add('is-done');
            button.setAttribute('title', 'Lien copié');
          };
          if (navigator.share) {
            navigator.share({ title: document.title, url }).catch(() => {});
          }
          else if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(done).catch(() => {});
          }
        });
      });

      once('gc-paged', '[data-gc-paged]', context).forEach((box) => {
        box.addEventListener('click', (event) => {
          const link = event.target.closest('a[data-gc-page]');
          if (!link || !window.fetch || !window.DOMParser) {
            return;
          }
          event.preventDefault();
          box.classList.add('is-loading');
          fetch(link.href, { credentials: 'same-origin' })
            .then((response) => (response.ok ? response.text() : Promise.reject()))
            .then((html) => {
              const doc = new DOMParser().parseFromString(html, 'text/html');
              const fresh = doc.getElementById(box.id);
              if (!fresh) {
                return Promise.reject();
              }
              box.innerHTML = fresh.innerHTML;
              box.classList.remove('is-loading');
              const next = box.querySelector(`a[data-gc-page][rel="${link.getAttribute('rel')}"]`) || box.querySelector('a[data-gc-page]');
              if (next) {
                next.focus({ preventScroll: true });
              }
            })
            .catch(() => {
              window.location.href = link.href;
            });
        });
      });
    },
  };
})(Drupal, once);
