<?php

namespace Drupal\pm_user_status\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Controller for user online & typing status.
 */
class UserStatusController extends ControllerBase {

  /**
   * Ping utilisateur connecté (online).
   */
  public function ping() {
    $account = $this->currentUser();

    if ($account->isAuthenticated()) {
      \Drupal::database()->merge('pm_user_online')
        ->key(['uid' => $account->id()])
        ->fields([
          'last_ping' => \Drupal::time()->getRequestTime(),
        ])
        ->execute();
    }

    return new JsonResponse(['status' => 'ok']);
  }

  /**
   * Liste des utilisateurs actifs + typing.
   */
  public function activeUsers() {
    $limit = \Drupal::time()->getRequestTime() - 10; // 10 secondes

    $result = \Drupal::database()->select('pm_user_online', 'p')
      ->fields('p', ['uid', 'is_typing', 'typing_to_uid'])
      ->condition('last_ping', $limit, '>=')
      ->execute()
      ->fetchAll();
    //  ->fetchCol();  

    $users = [];
    foreach ($result as $row) {
      $users[] = [
        'uid' => (int) $row->uid,
        'is_typing' => (int) $row->is_typing,
        'typing_to_uid' => (int) $row->typing_to_uid,
      ];
    }

    return new JsonResponse([
      'users' => $users,
    ]);
    /*return new JsonResponse([
      'users_actives' => array_map('intval', $uids),
    ]);*/
  }

    /**
   * Mise à jour du typing status.
   */
  public function typing(Request $request) {
    $account = $this->currentUser();

    if (!$account->isAuthenticated()) {
      return new JsonResponse(['error' => 'Not authenticated'], 403);
    }

    $status = (int) $request->query->get('status', 0);
    $to_uid = (int) $request->query->get('to_uid', 0);
    
    \Drupal::database()->merge('pm_user_online')
      ->key(['uid' => $account->id()])
      ->fields([
        'is_typing' => $status,
        'typing_to_uid' => $status === 1 ? $to_uid : NULL,
        'last_ping' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();

    return new JsonResponse([
      'status' => 'ok',
      'to_uid' => $to_uid,
      'is_typing' => $status,
    ]);
  }
}
