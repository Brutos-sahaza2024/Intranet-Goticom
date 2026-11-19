/**
 * @file
 * Demandes d'adhésion :
 * - bascule cartes / liste (mémorisée dans le navigateur) ;
 * - cartes immersives : apparition décalée des informations au survol /
 *   focus clavier, ouverture au toucher sur mobile.
 */
(function (Drupal, once) {
  const KEY = 'goticom.adhesions.view';
  const touch = window.matchMedia('(hover: none) and (pointer: coarse)');

  /** Affiche les lignes d'info une fois le bloc rendu (transition visible). */
  function show(card, on) {
    if (on) {
      requestAnimationFrame(() => requestAnimationFrame(() => card.classList.add('is-shown')));
    }
    else {
      card.classList.remove('is-shown');
    }
  }

  Drupal.behaviors.goticomAdhesions = {
    attach(context) {
      once('adh-view', '[data-adh-view]', context).forEach((root) => {
        const buttons = root.querySelectorAll('[data-adh-mode]');
        const apply = (mode) => {
          root.classList.toggle('is-list', mode === 'list');
          buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.adhMode === mode ? 'true' : 'false'));
        };
        let saved = 'grid';
        try { saved = window.localStorage.getItem(KEY) || 'grid'; } catch (e) { /* stockage indisponible */ }
        apply(saved);
        buttons.forEach((b) => b.addEventListener('click', () => {
          apply(b.dataset.adhMode);
          try { window.localStorage.setItem(KEY, b.dataset.adhMode); } catch (e) { /* stockage indisponible */ }
        }));
      });

      once('adh-card', '[data-adh-card]', context).forEach((card) => {
        const isOpen = () => card.matches(':hover, :focus-within') || card.classList.contains('is-open');
        const sync = () => show(card, isOpen());
        card.addEventListener('mouseenter', () => show(card, true));
        card.addEventListener('mouseleave', () => setTimeout(sync, 0));
        card.addEventListener('focusin', () => show(card, true));
        card.addEventListener('focusout', () => setTimeout(sync, 0));
        // Toucher (ou Entrée sur la carte) : ouvrir / replier, sauf sur un lien.
        const toggle = () => {
          const open = !card.classList.contains('is-open');
          card.classList.toggle('is-open', open);
          card.setAttribute('aria-expanded', open ? 'true' : 'false');
          show(card, open || (!touch.matches && card.matches(':hover')));
        };
        card.addEventListener('click', (e) => {
          if (e.target.closest('a, button') || !touch.matches) return;
          toggle();
        });
        card.addEventListener('keydown', (e) => {
          if (e.target === card && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); toggle(); }
        });
        card.setAttribute('aria-expanded', 'false');
      });
    },
  };
})(Drupal, once);
