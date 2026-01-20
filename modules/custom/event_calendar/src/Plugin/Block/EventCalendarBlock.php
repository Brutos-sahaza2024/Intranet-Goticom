<?php

namespace Drupal\event_calendar\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\node\Entity\Node;
use benhall14\phpCalendar\Calendar as Calendar;

/**
 * @Block(
 *   id = "event_calendar_block",
 *   admin_label = @Translation("Event Calendar")
 * )
 */
class EventCalendarBlock extends BlockBase {

  public function build() {
    return [
      '#theme' => 'event_calendar',
      '#attached' => [
        'library' => [
          'event_calendar/fullcalendar',
        ],
      ],
    ];
  }
}
