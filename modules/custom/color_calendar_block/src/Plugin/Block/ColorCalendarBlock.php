<?php

namespace Drupal\color_calendar_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * @Block(
 *   id = "color_calendar_block",
 *   admin_label = @Translation("Event Calendar"),
 * )
 */
class ColorCalendarBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    // Libellés des types d'événement : l'API ne renvoie que leur identifiant.
    $types = [];
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('type_d_evenement');
    foreach ($terms as $term) {
      $types[$term->tid] = $term->name;
    }

    return [
      '#theme' => 'color_calendar_block',
      '#attached' => [
        'library' => [
          'color_calendar_block/calendar',
        ],
        'drupalSettings' => [
          'colorCalendar' => ['eventTypes' => $types],
        ],
      ],
      '#cache' => [
        'tags' => ['taxonomy_term_list'],
      ],
    ];
  }

}
