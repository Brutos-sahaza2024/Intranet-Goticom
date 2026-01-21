<?php

namespace Drupal\member_dashboard\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

class DashboardController extends ControllerBase {

  protected $database;

  public function __construct(Connection $database) {
    $this->database = $database;
  }

  public static function create(ContainerInterface $container) {
    return new static($container->get('database'));
  }

  public function dashboard() {
    $query = $this->database->select('node_field_data', 'n');
    $query->condition('n.type', 'member');
    $query->fields('n', ['nid', 'title', 'created', 'status']);
    $query->leftJoin('node__field_email', 'e', 'n.nid = e.entity_id');
    $query->fields('e', ['field_email_value']);
    $query->orderBy('n.created', 'DESC');

    $results = $query->execute()->fetchAll();

    $total = 0;
    $actifs = 0;
    $inactifs = 0;
    $monthlyInscriptions = [];
    $dailyInscriptions = [];
    $cumulativeData = [];
    $latestMembers = [];

    foreach ($results as $row) {
      $total++;
      $status = (int) $row->status;

      $ym = date('Y-m', $row->created);
      $ymd = date('Y-m-d', $row->created);

      // Comptage mensuel
      if (!isset($monthlyInscriptions[$ym])) {
        $monthlyInscriptions[$ym] = 0;
      }
      $monthlyInscriptions[$ym]++;

      // Comptage journalier
      if (!isset($dailyInscriptions[$ymd])) {
        $dailyInscriptions[$ymd] = 0;
      }
      $dailyInscriptions[$ymd]++;

      // Statut
      if ($status === 1) {
        $actifs++;
      } else {
        $inactifs++;
      }

      // Derniers membres
      if (count($latestMembers) < 5) {
        $latestMembers[] = [
          'id' => $row->nid,
          'name' => $row->title,
          'email' => $row->field_email_value,
          'status' => $status,
          'date' => \Drupal::service('date.formatter')->format($row->created, 'custom', 'd/m/Y'),
        ];
      }
    }

    // Trier les mois chronologiquement
    ksort($monthlyInscriptions);

    // Données cumulées
    $cumulative = 0;
    foreach ($monthlyInscriptions as $month => $count) {
      $cumulative += $count;
      $cumulativeData[$month] = $cumulative;
    }

    // Taux de croissance mensuel
    $growthRates = [];
    $previous = null;
    foreach ($monthlyInscriptions as $month => $count) {
      if ($previous !== null) {
        $growth = $previous > 0 ? (($count - $previous) / $previous) * 100 : 0;
        $growthRates[$month] = round($growth, 2);
      } else {
        $growthRates[$month] = 0;
      }
      $previous = $count;
    }

    // Mois le plus actif
    $top_month = null;
    $top_month_count = 0;
    foreach ($monthlyInscriptions as $month => $count) {
      if ($count > $top_month_count) {
        $top_month = $month;
        $top_month_count = $count;
      }
    }

    // Jour de pic
    $top_day = null;
    $top_day_count = 0;
    foreach ($dailyInscriptions as $day => $count) {
      if ($count > $top_day_count) {
        $top_day = $day;
        $top_day_count = $count;
      }
    }

    return [
      '#theme' => 'member_dashboard',
      '#total' => $total,
      '#actifs' => $actifs,
      '#inactifs' => $inactifs,
      '#evolution_data' => $cumulativeData,
      '#growth_rates' => $growthRates,
      '#latest_members' => $latestMembers,
      '#top_month' => $top_month ? strtotime($top_month . '-01') : NULL,
      '#top_month_count' => $top_month_count,
      '#top_day' => $top_day ? strtotime($top_day) : NULL,
      '#top_day_count' => $top_day_count,
      '#attached' => [
        'library' => ['core/drupal.dialog.ajax'],
      ],
    ];
  }

}
