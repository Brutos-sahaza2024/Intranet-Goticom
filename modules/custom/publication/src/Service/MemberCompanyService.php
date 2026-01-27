<?php

namespace Drupal\publication\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;

class MemberCompanyService {

  protected AccountProxyInterface $currentUser;
  protected EntityTypeManagerInterface $entityTypeManager;

  public function __construct(
    AccountProxyInterface $current_user,
    EntityTypeManagerInterface $entity_type_manager
  ) {
    $this->currentUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Retourne le NID du member lié à l'utilisateur courant.
   */
  public function getCompanyId(): ?int {
    $uid = $this->currentUser->id();

    if (!$uid) {
      return NULL;
    }

    $query = $this->entityTypeManager
      ->getStorage('node')
      ->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'member')
      ->condition('field_representants', $uid)
      ->range(0, 1);

    $nids = $query->execute();

    return $nids ? (int) reset($nids) : NULL;
  }

}
