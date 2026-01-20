<?php

namespace Drupal\event_calendar\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for displaying a FullCalendar view of Event nodes.
 */
class EventCalendarController extends ControllerBase
{

  /**
   * Display the calendar page.
   */
  public function display()
  {
    return [
      '#theme' => 'event_calendar',
      '#attached' => [
        'library' => [
          'event_calendar/fullcalendar',
          'event_calendar/event_calendar'
        ],
      ],
    ];
  }

  /**
   * JSON endpoint to return event data.
   */
  public function getEvents()
  {
    $nodes = \Drupal::entityTypeManager()
      ->getStorage('node')
      ->loadByProperties(['type' => 'event']);

    $events = [];

    foreach ($nodes as $node) {
      if ($node->hasField('field_start_date') && !$node->get('field_start_date')->isEmpty()) {
        $start = $node->get('field_start_date')->value;
        $end = $node->hasField('field_end_date') && !$node->get('field_end_date')->isEmpty()
          ? $node->get('field_end_date')->value
          : $start;

        $events[] = [
          'title' => $node->label(),
          'start' => $start,
          'end' => $end,
          'url' => $node->toUrl()->toString(),
          //'color' => $this->getRandomColor(),
          'className' => 'test',
        ];
      }
    }

    return new JsonResponse($events);
  }

  private function getRandomColor()
  {
    $letters = '0123456789ABCDEF';
    $color = '#';
    for ($i = 0; $i < 6; $i++) {
      $color .= $letters[rand(0, 15)];
    }
    return $color;
  }

}