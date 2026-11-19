<?php

namespace Drupal\custom_member_api\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Demandes d'adhésion : liste, validation et refus.
 *
 * Une demande = un contenu « member » non publié créé par le formulaire
 * public « Inscription » (champs *_du_demandeur remplis).
 *
 * Valider :
 * - publie la fiche de l'entreprise ;
 * - crée le compte du demandeur (ou reprend le compte existant ayant le même
 *   e-mail) avec les rôles du site pour un contact d'entreprise :
 *   « Administrateur de membre » (leader) et « Représentant membre » (manager) ;
 * - l'ajoute comme représentant de l'entreprise (paragraphe
 *   field_representant), ce qui renseigne aussi sa société (field_societe,
 *   module member_representant_auto) et lui donne le droit de modifier la
 *   fiche (module member_reference_editor_access).
 *
 * Refuser : la fiche reste non publiée et la demande passe dans l'onglet
 * « Refusées » (elle peut encore être validée plus tard).
 */
class AdhesionController extends ControllerBase {

  /**
   * Rôles donnés au demandeur, comme les représentants existants.
   */
  const ROLES = ['leader', 'manager'];

  /**
   * Mot de passe initial des comptes créés.
   *
   * @todo Remplacer (point mis de côté, à traiter séparément).
   */
  const INITIAL_PASSWORD = 'Manao@hoana2025';

  /**
   * Collection clé-valeur des demandes refusées (nid => infos).
   */
  const REFUSED = 'custom_member_api.adhesion_refused';

  /**
   * Translitération (identifiants de compte).
   *
   * @var \Drupal\Component\Transliteration\TransliterationInterface
   */
  protected $transliteration;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = new static();
    $instance->transliteration = $container->get('transliteration');
    return $instance;
  }

  /**
   * Liste des demandes : compteurs, recherche, tri, cartes (ou liste).
   */
  public function page(Request $request) {
    $tab = $request->query->get('tab') === 'refused' ? 'refused' : 'pending';
    $search = mb_substr(trim((string) $request->query->get('q', '')), 0, 100);
    $sort = (string) $request->query->get('sort', '');
    $refused = $this->keyValue(self::REFUSED)->getAll();

    $nids = $this->entityTypeManager()->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'member')
      ->condition('status', 0)
      ->exists('field_email_du_demandeur')
      ->sort('created', 'DESC')
      ->execute();
    $requests = ['pending' => [], 'refused' => []];
    foreach ($this->entityTypeManager()->getStorage('node')->loadMultiple($nids) as $node) {
      $requests[isset($refused[$node->id()]) ? 'refused' : 'pending'][] = $node;
    }

    $date = \Drupal::service('date.formatter');
    $cards = [];
    foreach ($requests[$tab] as $node) {
      $first = trim((string) $node->get('field_prenom_du_demandeur')->value);
      $last = trim((string) $node->get('field_nom_du_demandeur')->value);
      $mail = trim((string) $node->get('field_email_du_demandeur')->value);
      $person = trim("$first $last");
      if ($search !== '' && mb_stripos($node->label() . ' ' . $person . ' ' . $mail, $search) === FALSE) {
        continue;
      }
      $existing = $mail ? $this->userByMail($mail) : NULL;
      $is_refused = isset($refused[$node->id()]);
      $cards[] = [
        'id' => $node->id(),
        'company' => $node->label(),
        'initial' => mb_strtoupper(mb_substr(trim($node->label()), 0, 1)),
        'logo' => $this->logoUrl($node),
        'image' => $this->imageUrl($node) ?: $this->logoUrl($node),
        'person' => $person,
        'job' => $node->get('field_fonction_du_demandeur')->value,
        'mail' => $mail,
        'phone' => $node->hasField('field_telephone') ? $node->get('field_telephone')->value : NULL,
        'address' => $node->hasField('field_adresse') ? trim((string) $node->get('field_adresse')->value) : NULL,
        'created' => $node->getCreatedTime(),
        'date' => $date->format($node->getCreatedTime(), 'custom', 'd/m/Y'),
        'ago' => $date->formatTimeDiffSince($node->getCreatedTime(), ['granularity' => 1]),
        'existing' => $existing ? $existing->getDisplayName() : NULL,
        'refused' => $is_refused ? $date->format($refused[$node->id()]['time'], 'custom', 'd/m/Y') : NULL,
        'view_url' => $node->toUrl()->toString(),
        'accept_url' => Url::fromRoute('custom_member_api.adhesion_accept', ['node' => $node->id()])->toString(),
        'refuse_url' => $is_refused ? NULL : Url::fromRoute('custom_member_api.adhesion_refuse', ['node' => $node->id()])->toString(),
      ];
    }
    if ($sort === 'old') {
      usort($cards, fn($a, $b) => $a['created'] <=> $b['created']);
    }
    elseif ($sort === 'az') {
      usort($cards, fn($a, $b) => strnatcasecmp($a['company'], $b['company']));
    }

    $base = Url::fromRoute('custom_member_api.adhesions');
    return [
      '#theme' => 'custom_member_api_adhesions',
      '#tab' => $tab,
      '#cards' => $cards,
      '#counts' => ['pending' => count($requests['pending']), 'refused' => count($requests['refused'])],
      '#urls' => [
        'pending' => $base->toString(),
        'refused' => Url::fromRoute('custom_member_api.adhesions', [], ['query' => ['tab' => 'refused']])->toString(),
        'form' => Url::fromRoute('entity.webform.canonical', ['webform' => 'inscription'])->toString(),
        'action' => $base->toString(),
      ],
      '#search' => $search,
      '#sort' => in_array($sort, ['old', 'az'], TRUE) ? $sort : '',
      '#attached' => ['library' => ['custom_member_api/adhesions']],
      '#cache' => ['max-age' => 0],
    ];
  }

  /**
   * Valide une demande.
   */
  public function accept(NodeInterface $node) {
    $this->assertRequest($node);
    $redirect = new RedirectResponse(Url::fromRoute('custom_member_api.adhesions')->toString());

    $mail = trim((string) $node->get('field_email_du_demandeur')->value);
    $first = trim((string) $node->get('field_prenom_du_demandeur')->value);
    $last = trim((string) $node->get('field_nom_du_demandeur')->value);
    $job = trim((string) $node->get('field_fonction_du_demandeur')->value);
    if (!$mail || !\Drupal::service('email.validator')->isValid($mail)) {
      $this->messenger()->addError('Adhésion non validée : l’e-mail du demandeur est absent ou invalide. Corrigez-le dans la fiche.');
      return $redirect;
    }

    $user = $this->userByMail($mail);
    $created = FALSE;
    if ($user) {
      // Un compte = une seule société (même règle que le formulaire membre).
      $companies = array_map('intval', array_column($user->get('field_societe')->getValue(), 'target_id'));
      if ($companies && !in_array((int) $node->id(), $companies, TRUE)) {
        $this->messenger()->addError(sprintf('Adhésion non validée : le compte %s (%s) est déjà rattaché à une autre entreprise.', $user->getDisplayName(), $mail));
        return $redirect;
      }
      foreach (self::ROLES as $role) {
        $user->addRole($role);
      }
      if ($user->isBlocked()) {
        $user->activate();
      }
      $user->save();
    }
    else {
      $user = $this->entityTypeManager()->getStorage('user')->create([
        'name' => $this->uniqueUsername($first, $last, $mail),
        'mail' => $mail,
        'init' => $mail,
        'status' => 1,
        'pass' => self::INITIAL_PASSWORD,
        'roles' => self::ROLES,
        'field_firstname' => $first,
        'field_lastname' => $last,
        // Liste fermée côté compte : on reprend la fonction si elle y figure.
        'field_job' => $this->jobKey($job),
        'field_phonenumber' => $node->hasField('field_telephone') ? $node->get('field_telephone')->value : NULL,
      ]);
      // Contrôle de l'identifiant et de l'e-mail seulement : les champs de
      // profil obligatoires (« À propos »…) sont remplis par le membre ensuite.
      foreach ($user->validate() as $violation) {
        if (preg_match('/^(name|mail)\b/', $violation->getPropertyPath())) {
          $this->messenger()->addError('Adhésion non validée : ' . strip_tags((string) $violation->getMessage()));
          return $redirect;
        }
      }
      $user->save();
      $created = TRUE;
    }

    // Représentant de l'entreprise (une seule fois).
    $linked = FALSE;
    foreach ($node->get('field_representant')->referencedEntities() as $paragraph) {
      if ((int) $paragraph->get('field_utilisateur')->target_id === (int) $user->id()) {
        $linked = TRUE;
      }
    }
    if (!$linked) {
      $node->get('field_representant')->appendItem(Paragraph::create([
        'type' => 'representants',
        'field_utilisateur' => $user->id(),
        // Comme les représentants existants : non exposé à l'API publique.
        'field_affiche' => 0,
      ]));
    }
    $node->setPublished();
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Adhésion validée par ' . $this->currentUser()->getDisplayName());
    // Publié : la notification « nouveau membre » part (intranet_notifications)
    // et la société du compte est renseignée (member_representant_auto).
    $node->save();
    $this->keyValue(self::REFUSED)->delete($node->id());

    if ($created) {
      $this->sendAccessMail($user, $first ?: $user->getDisplayName());
      $this->messenger()->addStatus(sprintf('Adhésion de %s validée. Compte « %s » créé (rôles Administrateur de membre et Représentant membre) et ajouté comme représentant ; ses accès lui ont été envoyés par e-mail.', $node->label(), $user->getAccountName()));
    }
    else {
      $this->messenger()->addStatus(sprintf('Adhésion de %s validée. Le compte existant %s a été ajouté comme représentant (rôles Administrateur de membre et Représentant membre).', $node->label(), $user->getDisplayName()));
    }
    return $redirect;
  }

  /**
   * Refuse une demande (la fiche reste non publiée).
   */
  public function refuse(NodeInterface $node) {
    $this->assertRequest($node);
    if ($node->isPublished()) {
      $this->messenger()->addError(sprintf('%s est déjà un membre publié : ce n’est plus une demande en attente.', $node->label()));
      return new RedirectResponse(Url::fromRoute('custom_member_api.adhesions')->toString());
    }
    $this->keyValue(self::REFUSED)->set($node->id(), [
      'time' => \Drupal::time()->getRequestTime(),
      'uid' => (int) $this->currentUser()->id(),
    ]);
    $this->messenger()->addWarning(sprintf('La demande d’adhésion de %s a été refusée.', $node->label()));
    return new RedirectResponse(Url::fromRoute('custom_member_api.adhesions', [], ['query' => ['tab' => 'refused']])->toString());
  }

  /**
   * URL du logo de la fiche (fichier ou adresse externe), ou NULL.
   */
  protected function logoUrl(NodeInterface $node): ?string {
    if (!$node->hasField('field_logo_wp') || $node->get('field_logo_wp')->isEmpty()) {
      return NULL;
    }
    $item = $node->get('field_logo_wp')->first();
    $file = $item->entity ?? NULL;
    if ($file && method_exists($file, 'getFileUri')) {
      return \Drupal::service('file_url_generator')->generateString($file->getFileUri());
    }
    $target = (string) ($item->getValue()['target_id'] ?? '');
    return preg_match('#^https?://#', $target) ? $target : NULL;
  }

  /**
   * Image de mise en avant de l'entreprise (média « teaser »), ou NULL.
   */
  protected function imageUrl(NodeInterface $node): ?string {
    if (!$node->hasField('field_teaser_media') || $node->get('field_teaser_media')->isEmpty()) {
      return NULL;
    }
    $media = $node->get('field_teaser_media')->entity;
    if (!$media || !$media->hasField('field_image') || $media->get('field_image')->isEmpty()) {
      return NULL;
    }
    $file = $media->get('field_image')->entity;
    return $file ? \Drupal::service('file_url_generator')->generateString($file->getFileUri()) : NULL;
  }

  /**
   * Seules les fiches « member » issues du formulaire sont des demandes.
   */
  protected function assertRequest(NodeInterface $node): void {
    if ($node->bundle() !== 'member' || !$node->hasField('field_email_du_demandeur')) {
      throw new NotFoundHttpException();
    }
  }

  /**
   * Compte ayant cet e-mail, ou NULL.
   */
  protected function userByMail(string $mail): ?UserInterface {
    $users = $this->entityTypeManager()->getStorage('user')->loadByProperties(['mail' => $mail]);
    return $users ? reset($users) : NULL;
  }

  /**
   * Clé de field_job correspondant à la fonction saisie (texte libre), ou NULL.
   */
  protected function jobKey(string $job): ?string {
    if ($job === '') {
      return NULL;
    }
    $norm = fn($v) => preg_replace('/[^a-z0-9]+/', ' ', strtolower($this->transliteration->transliterate($v, 'fr')));
    $wanted = trim($norm($job));
    $storage = $this->entityTypeManager()->getStorage('field_storage_config')->load('user.field_job');
    foreach ($storage ? $storage->getSetting('allowed_values') : [] as $key => $label) {
      if ($wanted === trim($norm($key)) || $wanted === trim($norm($label))) {
        return (string) $key;
      }
    }
    return NULL;
  }

  /**
   * Identifiant libre : « prenom.nom », puis « prenom.nom2 »…
   */
  protected function uniqueUsername(string $first, string $last, string $mail): string {
    $base = trim($first . '.' . $last, '.');
    if ($base === '') {
      $base = strstr($mail, '@', TRUE) ?: 'membre';
    }
    $base = strtolower($this->transliteration->transliterate($base, 'fr'));
    $base = trim(preg_replace('/[^a-z0-9._-]+/', '.', $base), '.') ?: 'membre';
    $base = mb_substr($base, 0, 50);
    $storage = $this->entityTypeManager()->getStorage('user');
    $name = $base;
    for ($i = 2; $storage->loadByProperties(['name' => $name]); $i++) {
      $name = $base . $i;
    }
    return $name;
  }

  /**
   * E-mail d'accès au portail (même contenu qu'avant, identifiant unique).
   */
  protected function sendAccessMail(UserInterface $user, string $greeting): void {
    $login = Url::fromRoute('user.login', [], ['absolute' => TRUE])->toString();
    $params = [
      'subject' => 'Vos accès au portail GOTICOM',
      'message' => '<html><body>Bonjour ' . Html::escape($greeting) . ',<br><br>'
        . 'Votre compte utilisateur a été créé sur le portail GOTICOM.<br><br>'
        . '<strong>Identifiant : </strong>' . Html::escape($user->getAccountName()) . '<br>'
        . '<strong>Mot de passe : </strong>' . self::INITIAL_PASSWORD . '<br><br>'
        . 'Vous pouvez vous connecter ici : <a href="' . $login . '">Connexion</a><br><br>'
        . 'Nous vous prions de mettre à jour vos informations personnelles et celles de votre entreprise.<br>'
        . 'Merci.</body></html>',
    ];
    \Drupal::service('plugin.manager.mail')->mail('custom_member_api', 'new_account_created', $user->getEmail(), $user->getPreferredLangcode(), $params, NULL, TRUE);
  }

}
