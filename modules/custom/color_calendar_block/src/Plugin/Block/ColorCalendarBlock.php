<?php

namespace Drupal\color_calendar_block\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Url;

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

    $create_url = Url::fromRoute('node.add', ['node_type' => 'event']);

    return [
      '#theme' => 'color_calendar_block',
      '#attached' => [
        'library' => [
          'color_calendar_block/calendar',
        ],
        'drupalSettings' => [
          'colorCalendar' => [
            'eventTypes' => $types,
            // Adresse de l'API relative à la racine du site (fonctionne aussi
            // quand Drupal est installé dans un sous-dossier, ex. /intranet).
            'apiUrl' => Url::fromRoute('view.evenements.rest_export_1', [], ['query' => ['_format' => 'json']])->toString(),
            // Création d'événement au clic sur une date (si le compte en a le droit).
            'canCreate' => $create_url->access(),
            'createUrl' => $create_url->toString(),
          ],
        ],
      ],
      '#cache' => [
        'tags' => ['taxonomy_term_list'],
        'contexts' => ['user.permissions'],
      ],
    ];
  }

}
