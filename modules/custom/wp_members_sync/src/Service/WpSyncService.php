<?php

namespace Drupal\wp_members_sync\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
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
      #return;
    }
    else {
      $this->updated++;
    }

    // Mapping simple
    $this->mapFields($node, $wp);
    $this->mapTaxonomies($node, $wp);
    $node->save();

    $this->inserted++;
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
