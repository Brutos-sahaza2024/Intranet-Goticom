/**
 * @file
 * Pages d'accès : bouton « afficher / masquer » dans les champs mot de passe.
 */
(function (Drupal, once) {
  Drupal.behaviors.goticomAccess = {
    attach(context) {
      once('gp-pass', '.user-form-page input[type="password"]', context).forEach((input) => {
        const wrap = document.createElement('span');
        wrap.className = 'gp-pass';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'gp-pass__toggle';
        btn.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
        const label = (shown) => {
          btn.setAttribute('aria-label', shown ? Drupal.t('Masquer le mot de passe') : Drupal.t('Afficher le mot de passe'));
          btn.setAttribute('aria-pressed', shown ? 'true' : 'false');
          btn.firstChild.className = shown ? 'bi bi-eye-slash' : 'bi bi-eye';
        };
        label(false);
        btn.addEventListener('click', () => {
          const shown = input.type === 'password';
          input.type = shown ? 'text' : 'password';
          label(shown);
          input.focus();
        });
        wrap.appendChild(btn);
      });
    },
  };
})(Drupal, once);
