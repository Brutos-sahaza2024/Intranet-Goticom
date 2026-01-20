<?php

namespace Drupal\wp_members_sync\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Encoder\Base64Encoder;

/**
 * Service de synchronisation des taxonomies WordPress vers Drupal.
 */
class WordPressTaxonomySync
{

  /**
   * The entity type manager.
   */
  protected $entityTypeManager;

  /**
   * The HTTP client.
   */
  protected $httpClient;

  /**
   * The logger.
   */
  protected $logger;

  /**
   * URL de base de l'API WordPress.
   */
  protected $wordpressApiUrl;

  /**
   * Mapping des taxonomies WordPress vers Drupal.
   * 
   * Configuration du mapping entre les vocabulaires.
   */
  protected $taxonomyMapping = [
    'categorie_membre' => "categorie_membre",
  ];

  /**
   * Constructeur.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    ClientInterface $http_client,
    LoggerInterface $logger
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->httpClient = $http_client;
    $this->logger = $logger;

    // À configurer via settings.php ou configuration Drupal
    $this->wordpressApiUrl = 'https://goticom.org.mg';
  }

  /**
   * Synchronise toutes les taxonomies configurées.
   */
  public function syncAllTaxonomies()
  {
    $results = [];

    foreach ($this->taxonomyMapping as $wp_taxonomy => $drupal_vocabulary) {
      try {
        $result = $this->syncTaxonomy($wp_taxonomy, $drupal_vocabulary);
        $results[$wp_taxonomy] = $result;
      } catch (\Exception $e) {
        $this->logger->error('Erreur lors de la synchronisation de @taxonomy: @message', [
          '@taxonomy' => $wp_taxonomy,
          '@message' => $e->getMessage(),
        ]);
        $results[$wp_taxonomy] = ['success' => FALSE, 'error' => $e->getMessage()];
      }
    }

    return $results;
  }

  /**
   * Synchronise une taxonomie spécifique.
   */
  public function syncTaxonomy($wp_taxonomy, $drupal_vocabulary)
  {
    // 1. Récupérer les termes depuis WordPress
    $wp_terms = $this->fetchWordPressTerms($wp_taxonomy);

    if (empty($wp_terms)) {
      return ['success' => FALSE, 'message' => 'Aucun terme trouvé dans WordPress'];
    }

    $vocabulary = $this->loadOrCreateVocabulary(
      $drupal_vocabulary,
      ucfirst(str_replace('_', ' ', $drupal_vocabulary))
    );

    // Première passe : termes sans parent
    foreach ($wp_terms as $wp_term) {
      $this->syncTerm($wp_term, $drupal_vocabulary);
    }

    // Deuxième passe : termes avec parent
    foreach ($wp_terms as $wp_term) {
      if ($wp_term['parent'] != 0) {
        $this->syncTermParents($wp_term, $drupal_vocabulary);
      }
    }

    return [
      'success' => TRUE,
      'total' => count($wp_terms)
    ];
  }

  /**
   * Récupère les termes depuis l'API WordPress.
   */
  protected function fetchWordPressTerms($taxonomy)
  {
    $url = rtrim($this->wordpressApiUrl, '/') . "/wp-json/wp/v2/{$taxonomy}";

    $all_terms = [];
    $page = 1;
    $per_page = 100;

    do {
      try {
        $response = $this->httpClient->request('GET', $url, [
          'headers' => [
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . (new Base64Encoder())->encodeString('A:Z'),
          ],
          'query' => [
            'per_page' => $per_page,
            'page' => $page,
            'hide_empty' => FALSE,
          ],
          'timeout' => 120,         
          'connect_timeout' => 30,
        ]);

        $terms = json_decode($response->getBody(), TRUE);

        if (empty($terms)) {
          break;
        }

        $all_terms = array_merge($all_terms, $terms);

        // Vérifier s'il y a d'autres pages
        $total_pages = (int) $response->getHeader('X-WP-TotalPages')[0] ?? 1;
        $page++;
      } catch (\Exception $e) {
        $this->logger->error('Erreur lors de la récupération des termes WP: @message', [
          '@message' => $e->getMessage(),
        ]);
        break;
      }
    } while ($page <= $total_pages);

    return $all_terms;
  }

  /**
   * Crée un mapping des termes Drupal existants.
   * 
   * Utilise l'ID WordPress comme clé de correspondance (recommandé car immuable).
   */
  protected function getDrupalTermsMap($vocabulary_id)
  {
    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties(['vid' => $vocabulary_id]);

    $map = [];
    foreach ($terms as $term) {
      // Mapping par ID WordPress (PRIORITÉ 1 - immuable)
      if ($term->hasField('field_wp_id') && !$term->get('field_wp_id')->isEmpty()) {
        $wp_id = $term->get('field_wp_id')->value;
        $map['id'][$wp_id] = $term;
      }

      // Mapping par nom (fallback seulement)
      $name = strtolower(trim($term->getName()));
      $map['name'][$name] = $term;
    }

    return $map;
  }


  /**
   * Synchronise un terme individuel.
   */
  protected function syncTerm(array $wp_term, string $drupal_vocabulary): void
  {
    // Sécurité minimale
    if (empty($wp_term['id']) || empty($wp_term['name'])) {
      return;
    }

    $wp_id = (int) $wp_term['id'];
    $wp_slug = $wp_term['slug'] ?? '';
    $wp_name = html_entity_decode($wp_term['name'], ENT_QUOTES, 'UTF-8');
    $wp_description = $wp_term['description'] ?? '';
    // On ignore le parent pour l'instant - sera géré dans syncTermParents()

    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'vid' => $drupal_vocabulary,
        'field_wp_id' => $wp_id,
      ]);

    /** @var \Drupal\taxonomy\Entity\Term|null $drupal_term */
    $drupal_term = reset($terms) ?: NULL;

    if (!$drupal_term) {
      // Créer le nouveau terme SANS parent (parent = 0 par défaut)
      $drupal_term = Term::create([
        'vid' => $drupal_vocabulary,
        'name' => $wp_name,
        'description' => $wp_description,
        'field_wp_id' => $wp_id,
        'field_wp_slug' => $wp_slug,
        'parent' => 0, // Pas de parent pour l'instant
      ]);

      $drupal_term->save();

      return;
    }

    // Mise à jour du terme existant (toujours SANS toucher au parent)
    $needs_update = FALSE;

    if ($drupal_term->getName() !== $wp_name) {
      $drupal_term->setName($wp_name);
      $needs_update = TRUE;
    }

    if ($drupal_term->getDescription() !== $wp_description) {
      $drupal_term->setDescription($wp_description);
      $needs_update = TRUE;
    }

    if ($drupal_term->hasField('field_wp_slug')) {
      $current_slug = $drupal_term->get('field_wp_slug')->value;
      if ($current_slug !== $wp_slug) {
        $drupal_term->set('field_wp_slug', $wp_slug);
        $needs_update = TRUE;
      }
    }

    if ($needs_update) {
      $drupal_term->save();
    }
  }

  /**
   * Synchronise les relations parent-enfant des termes.
   * À appeler APRÈS syncTerm() pour tous les termes.
   *
   * @param array $wp_terms
   *   Tableau des termes WordPress avec leurs parents.
   * @param string $drupal_vocabulary
   *   Machine name du vocabulaire Drupal.
   */
  protected function syncTermParents(array $wp_term, string $drupal_vocabulary): void
  {

    $wp_id = (int) $wp_term['id'];
    $wp_parent_id = (int) ($wp_term['parent'] ?? 0);

    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'vid' => $drupal_vocabulary,
        'field_wp_id' => $wp_id,
      ]);

    /** @var \Drupal\taxonomy\Entity\Term|null $drupal_term */
    $drupal_term = reset($terms) ?: NULL;

    if (!$drupal_term) {
      $this->logger->warning(
        'Terme Drupal introuvable pour WP ID: @wp_id lors de la sync des parents',
        ['@wp_id' => $wp_id]
      );
    }

    $parent_tid = $this->findDrupalParentIdByWpId(
      $wp_parent_id,
      $drupal_vocabulary
    );

    $current_parent = $drupal_term->get('parent')->target_id ?? 0;
    if ($current_parent != $parent_tid) {
      $drupal_term->set('parent', $parent_tid);
      $drupal_term->save();
    }
  }

  protected function findDrupalParentIdByWpId(int $wp_parent_id, string $vid): int
  {
    $terms = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'vid' => $vid,
        'field_wp_id' => $wp_parent_id,
      ]);

    $parent = reset($terms);
    return $parent ? (int) $parent->id() : 0;
  }


  /**
   * Trouve l'ID du parent Drupal à partir de l'ID WordPress.
   */
  protected function findDrupalParentId($wp_parent_id, $drupal_terms_map)
  {
    if (isset($drupal_terms_map['id'][$wp_parent_id])) {
      return $drupal_terms_map['id'][$wp_parent_id]->id();
    }
    return 0;
  }

  /**
   * Vérifie si un champ existe sur un type d'entité.
   */
  protected function fieldExists($entity_type, $bundle, $field_name)
  {
    $field_definitions = $this->entityTypeManager
      ->getStorage('field_config')
      ->loadByProperties([
        'entity_type' => $entity_type,
        'bundle' => $bundle,
        'field_name' => $field_name,
      ]);

    return !empty($field_definitions);
  }
  /**
   * Charge un vocabulaire Drupal ou le crée s'il n'existe pas.
   */
  protected function loadOrCreateVocabulary(string $vid, string $label): Vocabulary
  {
    $vocabulary = Vocabulary::load($vid);

    if (!$vocabulary) {
      $vocabulary = Vocabulary::create([
        'vid' => $vid,
        'name' => $label,
        'description' => '',
      ]);
      $vocabulary->save();

      $this->logger->notice(
        'Vocabulaire "@vid" créé automatiquement.',
        ['@vid' => $vid]
      );

      // 👉 Création du champ WP ID
      $this->ensureWpIdFieldExists($vid);
    }

    return $vocabulary;
  }

  protected function ensureWpIdFieldExists(string $vid): void
  {
    // Stockage du champ
    if (!FieldStorageConfig::loadByName('taxonomy_term', 'field_wp_id')) {
      FieldStorageConfig::create([
        'field_name'  => 'field_wp_id',
        'entity_type' => 'taxonomy_term',
        'type'        => 'integer',
        'cardinality' => 1,
        'settings'    => [
          'unsigned' => TRUE,
        ],
      ])->save();

      $this->logger->notice('Field storage field_wp_id créé.');
    }

    // Champ attaché au vocabulaire
    if (!FieldConfig::loadByName('taxonomy_term', $vid, 'field_wp_id')) {
      FieldConfig::create([
        'field_name'  => 'field_wp_id',
        'entity_type' => 'taxonomy_term',
        'bundle'      => $vid,
        'label'       => 'WordPress term ID',
        'required'    => TRUE,
      ])->save();

      $this->logger->notice(
        'Champ field_wp_id ajouté au vocabulaire "@vid".',
        ['@vid' => $vid]
      );
    }
  }
}



/**
 * Créer les champs personnalisés dans Drupal:
 * 
 * OBLIGATOIRE (pour la correspondance):
 * drush field:create taxonomy_term secteur_activite field_wp_id --field-type=integer --field-label="WordPress ID"
 * 
 * OPTIONNEL (pour référence seulement):
 * drush field:create taxonomy_term secteur_activite field_wp_slug --field-type=string --field-label="WordPress Slug"
 * 
 * (Répéter pour chaque vocabulaire: localisation, type_batiment, etc.)
 * 
 * L'ID WordPress est IMMUABLE et donc le meilleur identifiant unique pour la correspondance.
 * Le slug peut changer dans WordPress, donc il n'est pas fiable pour le matching.
 */
