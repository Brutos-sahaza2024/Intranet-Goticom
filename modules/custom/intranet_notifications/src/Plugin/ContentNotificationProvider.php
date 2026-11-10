<?php

namespace Drupal\intranet_notifications\Plugin\DbNotificationProvider;

use Drupal\notification_system_database\DbNotificationProviderPluginBase;

/**
 * @DbNotificationProvider (
 *   id = "content_notifications",
 *   label = @Translation("Content Notifications"),
 *   description = @Translation("Notifications pour likes, commentaires, articles, événements")
 * )
 */
class ContentNotificationProvider extends DbNotificationProviderPluginBase {
  
  public function getTypes() {
    return [
      'new_article',
      'new_event',
      'new_comment',
      'new_like',
      'new_dislike',
      'new_custom_node',
    ];
  }
}