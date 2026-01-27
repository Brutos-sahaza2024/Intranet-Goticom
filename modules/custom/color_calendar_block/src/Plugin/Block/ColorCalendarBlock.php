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
    return [
      '#theme' => 'color_calendar_block',
      '#attached' => [
        'library' => [
          'color_calendar_block/calendar',
        ],
      ],
    ];
  }

}
