<?php

namespace Drupal\goticom_home\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Page « Recherche » appelée par la barre de recherche de l'accueil.
 *
 * - Contenus : index Search API « content » (texte intégral, droits d'accès
 *   appliqués par l'index) ; à défaut, recherche dans les titres.
 * - Membres : prénom, nom ou identifiant des comptes actifs.
 */
class SearchController extends ControllerBase {

  /**
   * Nombre maximum de résultats par section.
   */
  const LIMIT_NODES = 30;
  const LIMIT_USERS = 12;

  /**
   * Page de résultats.
   */
  public function page(Request $request): array {
    $q = trim((string) $request->query->get('q', ''));
    $q = mb_substr($q, 0, 100);

    $nodes = [];
    $users = [];
    if (mb_strlen($q) >= 2) {
      $nodes = $this->searchNodes($q);
      $users = $this->searchUsers($q);
    }

    $types = [];
    foreach ($this->entityTypeManager()->getStorage('node_type')->loadMultiple() as $type) {
      $types[$type->id()] = $type->label();
    }
    $items = [];
    foreach ($nodes as $node) {
      $items[] = [
        'title' => $node->label(),
        'url' => $node->toUrl()->toString(),
        'type' => $types[$node->bundle()] ?? $node->bundle(),
        'date' => goticom_home_format($node->getCreatedTime(), 'j') . ' ' . goticom_home_month($node->getCreatedTime(), FALSE) . ' ' . goticom_home_format($node->getCreatedTime(), 'Y'),
      ];
    }
    $people = [];
    foreach ($users as $account) {
      $people[] = goticom_home_avatar($account);
    }

    return [
      '#theme' => 'goticom_home_search',
      '#summary' => $q,
      '#items' => $items,
      '#extra' => ['people' => $people, 'searched' => mb_strlen($q) >= 2],
      '#attached' => ['library' => ['goticom_home/home']],
      '#cache' => [
        'contexts' => ['url.query_args:q', 'user'],
        'tags' => ['node_list', 'user_list'],
      ],
    ];
  }

  /**
   * Contenus correspondant à la recherche.
   *
   * @return \Drupal\node\NodeInterface[]
   */
  protected function searchNodes(string $q): array {
    if ($this->moduleHandler()->moduleExists('search_api')) {
      try {
        $index = $this->entityTypeManager()->getStorage('search_api_index')->load('content');
        if ($index && $index->status()) {
          $query = $index->query();
          $query->keys($q);
          $query->addCondition('status', TRUE);
          $query->range(0, self::LIMIT_NODES);
          $nodes = [];
          foreach ($query->execute()->getResultItems() as $item) {
            $node = $item->getOriginalObject()?->getValue();
            if ($node instanceof NodeInterface && $node->access('view')) {
              $nodes[$node->id()] = $node;
            }
          }
          // Les titres ne sont pas indexés en texte intégral : on complète.
          foreach ($this->titleMatches($q) as $id => $node) {
            $nodes[$id] = $nodes[$id] ?? $node;
          }
          return array_slice($nodes, 0, self::LIMIT_NODES, TRUE);
        }
      }
      catch (\Exception $e) {
        $this->getLogger('goticom_home')->warning('Recherche Search API indisponible : @m', ['@m' => $e->getMessage()]);
      }
    }
    return $this->titleMatches($q);
  }

  /**
   * Contenus publiés dont le titre contient la recherche.
   */
  protected function titleMatches(string $q): array {
    $storage = $this->entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('status', 1)
      ->condition('title', $q, 'CONTAINS')
      ->sort('created', 'DESC')
      ->range(0, self::LIMIT_NODES)
      ->execute();
    return $storage->loadMultiple($ids);
  }

  /**
   * Membres actifs dont le nom correspond à la recherche.
   *
   * @return \Drupal\user\UserInterface[]
   */
  protected function searchUsers(string $q): array {
    if (!$this->currentUser()->hasPermission('access user profiles')) {
      return [];
    }
    $storage = $this->entityTypeManager()->getStorage('user');
    $query = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('status', 1)
      ->condition('uid', 0, '>');
    $or = $query->orConditionGroup()->condition('name', $q, 'CONTAINS');
    $definitions = $this->entityFieldManager()->getFieldStorageDefinitions('user');
    foreach (['field_firstname', 'field_lastname'] as $field) {
      if (isset($definitions[$field])) {
        $or->condition($field, $q, 'CONTAINS');
      }
    }
    $ids = $query->condition($or)->sort('created', 'DESC')->range(0, self::LIMIT_USERS)->execute();
    return array_filter($storage->loadMultiple($ids), fn($u) => $u instanceof UserInterface && $u->access('view'));
  }

  /**
   * Service entity_field.manager.
   */
  protected function entityFieldManager() {
    return \Drupal::service('entity_field.manager');
  }

}
