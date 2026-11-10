<?php

namespace Drupal\wp_members_sync\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\paragraphs\Entity\Paragraph;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Robo\Task\Bower\Base;
use Symfony\Component\Mime\Encoder\Base64Encoder;

class WpSyncService
{

  protected ClientInterface $httpClient;
  protected EntityTypeManagerInterface $entityTypeManager;
  protected LoggerInterface $logger;
  protected int $inserted = 0;
  protected int $updated = 0;
  protected int $skipped = 0;
  protected int $totalApi = 0;

  // slug de la taxonomie dans WP => champ de la taxonomie dans drupal membre
  protected $taxonomyMapping = [
    'categorie_membre' => 'categorie_membre'
  ];

  public function __construct(
    ClientInterface $httpClient,
    EntityTypeManagerInterface $entityTypeManager,
    LoggerInterface $logger
  ) {
    $this->httpClient = $httpClient;
    $this->entityTypeManager = $entityTypeManager;
    $this->logger = $logger;
  }

  public function sync(int $page = 1, int $per_page = 20): array
  {

    $base_url = 'https://goticom.org.mg/wp-json/wp/v2/membre';

    $all_terms = [];
    $page = 1;
    $per_page = 100;

    do {
      try {
        $response = $this->httpClient->request('GET', $base_url, [
          'headers' => [
            'Accept' => 'application/json',
          ],
          'query' => [
            'per_page' => $per_page,
            'page' => $page,
            'hide_empty' => FALSE,
          ],
          'timeout' => 120,
          'connect_timeout' => 30,
        ]);

        if ($page === 1) {
          $this->totalApi = (int) ($response->getHeader('X-WP-Total')[0] ?? 0);
        }

        $terms = json_decode($response->getBody(), TRUE);

        if (empty($terms)) {
          break;
        }

        $all_terms = array_merge($all_terms, $terms);

        $total_pages = (int) $response->getHeader('X-WP-TotalPages')[0] ?? 1;
        $page++;
      } catch (\Exception $e) {
        $this->logger->error('Erreur lors de la récupération des termes WP: @message', [
          '@message' => $e->getMessage(),
        ]);
        break;
      }
    } while ($page <= $total_pages);

    $this->inserted = 0;
    $this->updated = 0;
    $this->skipped  = 0;

    foreach ($all_terms as $item) {
      $this->importMember($item);
    }

    return $this->getStats();
  }

  private function importMember($wp)
  {
    // Vérifier si le contenu existe déjà (via field_id_membre_wp)
    $nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'type' => 'member',
      'field_id_membre_wp' => $wp['id'],
    ]);

    $node = $nodes ? reset($nodes) : NULL;

    if (!$node) {
      $node = $this->entityTypeManager->getStorage('node')->create([
        'type' => 'member',
        'title' => $this->clean_title($wp['title']['rendered']),
        'field_id_membre_wp' => $wp['id'],
      ]);
      $this->inserted++;
      #return;
    } else {
      $this->updated++;
    }

    // Mapping simple
    $this->mapFields($node, $wp);
    $this->mapTaxonomies($node, $wp);
    $node->save();
  }

  function format_phone_and_leader($string_numbers)
  {
    if (empty($string_numbers)) {
      return [];
    }

    $numbers = explode('/', $string_numbers);
    $result = [];

    foreach ($numbers as $num) {
      $num = trim($num);
      if ($num === '') continue;
      $result[] = [
        'value'  => $num
      ];
    }

    return $result;
  }

  private function parseLeaders($string): array
  {
    if (empty($string)) {
      return [];
    }

    $people = explode('/', $string);
    $result = [];

    foreach ($people as $person) {
      $person = trim(preg_replace('/\s+/', ' ', $person)); // clean espaces

      if (!$person) {
        continue;
      }

      $parts = explode(' ', $person);

      if (count($parts) < 2) {
        // cas bizarre : un seul mot → on skip ou fallback
        continue;
      }

      $nom = strtoupper(array_shift($parts)); // NOM
      $prenom = implode(' ', $parts);         // reste = prénom(s)

      // Optionnel : format propre
      $prenom = ucwords(strtolower($prenom));

      $result[] = [
        'nom' => $nom,
        'prenom' => $prenom,
      ];
    }

    return $result;
  }

  public function syncOneMember(int $wp_id): array
  {
    $url = "https://goticom.org.mg/wp-json/wp/v2/membre/$wp_id";

    $this->inserted = 0;
    $this->updated = 0;
    $this->skipped = 0;
    $this->totalApi = 1;

    try {

      $response = $this->httpClient->request('GET', $url, [
        'headers' => [
          'Accept' => 'application/json',
        ],
        'timeout' => 120,
        'connect_timeout' => 30,
      ]);

      $member = json_decode($response->getBody(), TRUE);

      if (empty($member)) {
        $this->logger->warning("Membre WP vide pour ID $wp_id");
        return $this->getStats();
      }

      $this->importMember($member);
    } catch (\Exception $e) {

      $this->logger->error('Erreur sync membre WP @id : @message', [
        '@id' => $wp_id,
        '@message' => $e->getMessage(),
      ]);
    }

    return $this->getStats();
  }

  private function getOrCreateUser($nom, $prenom, $email = NULL)
  {
    $storage = $this->entityTypeManager->getStorage('user');

    // Priorité : email
    if ($email) {
      $users = $storage->loadByProperties(['mail' => $email]);
    } else {
      $username = strtolower($nom . '.' . $prenom);
      $username = str_replace(' ', '.', $username);
      $users = $storage->loadByProperties(['name' => $username]);
    }

    if ($users) {
      return reset($users);
    }

    // Création
    $username = strtolower($nom . '.' . $prenom);
    $username = str_replace(' ', '.', $username);

    $user = $storage->create([
      'name' => $username,
      'status' => 1,
    ]);
    $user->setPassword('membre.goticom2026');

    // Si tu as des champs custom
    if ($user->hasField('field_lastname')) {
      $user->set('field_lastname', $nom);
    }
    if ($user->hasField('field_firstname')) {
      $user->set('field_firstname', $prenom);
    }

    $user->addRole('manager');
    $user->addRole('leader');
    $user->save();

    return $user;
  }

  private function mapTaxonomies($node, array $wp): void
  {
    $termStorage = $this->entityTypeManager->getStorage('taxonomy_term');

    foreach ($this->taxonomyMapping as $wpKey => $drupalVid) {

      // Ex: secteur_activity => [52, 65]
      if (empty($wp[$wpKey]) || !is_array($wp[$wpKey])) {
        continue;
      }

      $wpIds = array_filter($wp[$wpKey]);
      if (empty($wpIds)) {
        continue;
      }

      // Charger les termes Drupal via field_wp_id
      $terms = $termStorage->loadByProperties([
        'vid' => $wpKey,
        'field_wp_id' => $wpIds,
      ]);

      if (empty($terms)) {
        continue;
      }

      // Nom du champ node = field_{wpKey}
      $fieldName = 'field_' . $drupalVid;

      if (!$node->hasField($fieldName)) {
        $this->logger->warning(
          'Champ @field absent sur le node pour le vocabulaire @vid',
          [
            '@field' => $fieldName,
            '@vid' => $drupalVid,
          ]
        );
        continue;
      }

      // Affectation multi-valeurs
      $node->set(
        $fieldName,
        array_map(
          fn($term) => ['target_id' => $term->id()],
          $terms
        )
      );
    }
  }

  public function getStats(): array
  {
    return [
      'total_api' => $this->totalApi,
      'inserted'  => $this->inserted,
      'updated'   => $this->updated,
      'skipped'   => $this->skipped,
    ];
  }

  private function mapFields($node, $wp): void
  {
    $node->set('field_logo_wp', $wp['yoast_head_json']['og_image'][0]['url'] ?? '');
    $node->set('field_dirigeants', $this->format_phone_and_leader($wp['nom_et_prenom']));
    $node->set('field_email', $wp['email']);
    $node->set('field_telephone', $this->format_phone_and_leader($wp['telephone']));

    $node->set('field_site_web', ['uri' => $wp['site_web']]);
    $node->set('field_linkedin', ['uri' => $wp['linkedin']]);
    $node->set('field_facebook', ['uri' => $wp['facebook']]);

    // HTML
    $node->set('body', [
      'value' => $wp['description'],
      'format' => 'full_html',
    ]);
    $node->set('field_adresse', $wp['addresse']);

    $leaders = $this->parseLeaders($wp['nom_et_prenom']);

    $newUserIds = [];

    foreach ($leaders as $leader) {
      $user = $this->getOrCreateUser(
        $leader['nom'],
        $leader['prenom']
      );

      $newUserIds[] = $user->id();
    }

    if ($node->hasField('field_representant')) {

      $items = $node->get('field_representant');

      $existing_user_ids = [];

      // 1. Récupérer les users déjà liés
      foreach ($items as $item) {
        if ($paragraph = $item->entity) {
          if ($user = $paragraph->get('field_utilisateur')->entity) {
            $existing_user_ids[] = $user->id();
          }
        }
      }

      // 2. Filtrer les nouveaux users (éviter doublons)
      $new_ids = array_diff($newUserIds, $existing_user_ids);

      // 3. Créer les nouveaux paragraphes
      $new_paragraphs = [];

      foreach ($new_ids as $uid) {
        $paragraph = Paragraph::create([
          'type' => 'representants',
          'field_utilisateur' => [
            'target_id' => $uid,
          ],
        ]);

        $paragraph->save();

        $new_paragraphs[] = $paragraph;
      }

      // 4. Ajouter au champ sans écraser
      foreach ($new_paragraphs as $paragraph) {
        $items->appendItem($paragraph);
      }

      // 5. Sauvegarder le node si nécessaire
      $node->save();
    }
  }

  function clean_title($title)
  {
    // Convertit les entités HTML comme &#8217;
    $title = html_entity_decode($title, ENT_QUOTES, 'UTF-8');

    // Mettre format "joli" (première lettre majuscule de chaque mot)
    $title = ucwords(strtolower($title));

    return $title;
  }
}
