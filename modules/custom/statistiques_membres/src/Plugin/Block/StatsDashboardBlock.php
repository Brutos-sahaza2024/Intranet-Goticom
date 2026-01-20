<?php

namespace Drupal\statistiques_membres\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Tableau de bord — Statistiques Membres' Block.
 *
 * @Block(
 *   id = "statistiques_membres_dashboard",
 *   admin_label = @Translation("Tableau de bord - Statistiques Membres"),
 * )
 */
class StatsDashboardBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs the block.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
 public function build() {
  $user_storage = $this->entityTypeManager->getStorage('user');

  $active_count = (int) $user_storage->getQuery()->accessCheck(FALSE)->condition('status', 1)->count()->execute();
  $inactive_count = (int) $user_storage->getQuery()->accessCheck(FALSE)->condition('status', 0)->count()->execute();
  $total = $active_count + $inactive_count;

  $months = [];
  $monthly_counts = [];
  $now = new \DateTime('now', new \DateTimeZone(date_default_timezone_get()));

  for ($i = 5; $i >= 0; $i--) {
    $dt = clone $now;
    $dt->modify("-{$i} months");
    $months[] = $dt->format('Y-m');

    $start = new \DateTime($dt->format('Y-m-01 00:00:00'), new \DateTimeZone(date_default_timezone_get()));
    $end = clone $start;
    $end->modify('last day of this month')->setTime(23, 59, 59);

    $count = (int) $user_storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('created', [$start->getTimestamp(), $end->getTimestamp()], 'BETWEEN')
      ->count()
      ->execute();

    $monthly_counts[] = $count;
  }

  return [
    '#theme' => 'stats_dashboard', // le nom du fichier Twig (stats-dashboard.html.twig)
    '#active' => $active_count,
    '#inactive' => $inactive_count,
    '#total' => $total,
    '#months' => $months,
    '#monthly_counts' => $monthly_counts,
    '#hist' => [
      'labels' => $months,
      'data' => $monthly_counts,
    ],
    '#attached' => [
      'library' => ['statistiques_membres/charts'],
      'drupalSettings' => [
        'statistiquesMembres' => [
          'active' => $active_count,
          'inactive' => $inactive_count,
          'total' => $total,
          'months' => $months,
          'monthly_counts' => $monthly_counts,
          'hist' => [
            'labels' => $months,
            'data' => $monthly_counts,
          ],
        ],
      ],
    ],
  ];
}


  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    return AccessResult::allowed();
  }

}
