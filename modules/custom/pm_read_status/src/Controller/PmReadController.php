<?php

namespace Drupal\pm_read_status\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

class PmReadController extends ControllerBase {

  protected $currentUser;

  public function __construct(AccountProxyInterface $current_user) {
    $this->currentUser = $current_user;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('current_user')
    );
  }

  public function markRead($thread_id) {

    $uid = $this->currentUser->id();
    $connection = \Drupal::database();

    $exists = $connection->select('pm_read_status', 'p')
      ->fields('p', ['id'])
      ->condition('id_user_recept_message', $thread_id)
      ->condition('id_user_send_message', $uid)
      ->execute()
      ->fetchField();

    if ($exists) {
      $connection->update('pm_read_status')
        ->fields([
          'is_read' => 1,
          'updated' => time(),
        ])
        ->condition('id', $exists)
        ->execute();
    }
    else {
      $connection->insert('pm_read_status')
        ->fields([
          'id_user_recept_message' => $thread_id,
          'id_user_send_message' => $uid,
          'is_read' => 1,
          'updated' => time(),
        ])
        ->execute();
    }

    return new JsonResponse([
      'status' => 'success',
      'id_user_recept_message' => $thread_id,
      'id_user_send_message' => $uid,
    ]);
  }

  public function checkRead($thread_id) { 
    $uid = $this->currentUser()->id();
    $connection = \Drupal::database();
    // 1. Récupération du tout dernier enregistrement par ID
    $record = $connection->select('pm_read_status', 'p')
      ->fields('p', [
        'is_read',
        'id_user_send_message',
        'id_user_recept_message'
      ])
      ->condition('p.thread_id', $thread_id)
      ->orderBy('p.id', 'DESC') // Le plus grand ID est le dernier message réel
      ->range(0, 1)
      ->execute()
      ->fetchAssoc();

    // 2. Gestion du cas où le thread n'existe pas
    if (!$record) {
      return new JsonResponse([
        'is_read' => 0,
        'role' => 'none'
      ]);
    }

    // 3. Détermination dynamique du rôle
    $role = null;
    if ($record['id_user_recept_message'] == $uid) {
      $role = 'receiver';
    } elseif ($record['id_user_send_message'] == $uid) {
      $role = 'sender';
    }

    // 4. Retour de la réponse si l'utilisateur fait partie de la conversation
    if (isset($role)) {
      return new JsonResponse([
        'is_read' => (int) $record['is_read'], // Cast en int pour la propreté JSON
        'role' => $role
      ]);
    }

    // Cas par défaut si l'utilisateur n'est ni expéditeur ni récepteur
    return new JsonResponse(['error' => 'Accès refusé'], 403);
  }

  public function updateStatus(Request $request) {
    
    $currentUser = $this->currentUser->id();
    $content = json_decode($request->getContent(), TRUE);
    if ($content['id_user_sender']) {
      // Mise à jour de votre table personnalisée v $currentUser == $id_user_recept)
     \Drupal::database()->update('pm_read_status')
        ->fields(['is_read' => 1, 'updated' => time()])
        ->condition('id_user_recept_message', $currentUser)  
        ->condition('id_user_send_message', $content['id_user_sender'])
        // Vous pouvez ajouter une condition sur le thread_id ici
        ->execute();
      return new JsonResponse(['status' => 'success']);
    }

    return new JsonResponse(['status' => 'error'], 400);
  }
}
