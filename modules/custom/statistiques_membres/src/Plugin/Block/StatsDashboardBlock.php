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
  $tz = new \DateTimeZone(date_default_timezone_get());
  $now = \Drupal::time()->getRequestTime();

  // 1. Croissance sur 12 mois : inscriptions du mois (barres) et nombre total
  // de membres en fin de mois (courbe).
  $months = [];
  $signups = [];
  $cumulative = [];
  $first = new \DateTime('first day of this month 00:00:00', $tz);
  $first->modify('-11 months');
  for ($i = 0; $i < 12; $i++) {
    $start = (clone $first)->modify("+{$i} months");
    $end = (clone $start)->modify('+1 month');
    $months[] = $start->format('Y-m');
    $signups[] = (int) $user_storage->getQuery()->accessCheck(FALSE)
      ->condition('uid', 0, '>')
      ->condition('created', [$start->getTimestamp(), $end->getTimestamp() - 1], 'BETWEEN')
      ->count()->execute();
    $cumulative[] = (int) $user_storage->getQuery()->accessCheck(FALSE)
      ->condition('uid', 0, '>')
      ->condition('created', $end->getTimestamp(), '<')
      ->count()->execute();
  }

  // 2. Engagement : dernière connexion des comptes actifs.
  $buckets = [
    'week' => ['Cette semaine', 7 * 86400],
    'month' => ['Ce mois-ci', 30 * 86400],
    'quarter' => ['1 à 3 mois', 90 * 86400],
    'older' => ['Plus de 3 mois', NULL],
  ];
  $engagement = [];
  $previous = $now;
  foreach ($buckets as $key => [$label, $age]) {
    $query = $user_storage->getQuery()->accessCheck(FALSE)
      ->condition('uid', 0, '>')
      ->condition('status', 1)
      ->condition('access', 0, '>')
      ->condition('access', $previous, '<=');
    if ($age !== NULL) {
      $query->condition('access', $now - $age, '>');
      $previous = $now - $age;
    }
    $engagement[] = ['label' => $label, 'value' => (int) $query->count()->execute()];
  }
  $engagement[] = [
    'label' => 'Jamais connecté',
    'value' => (int) $user_storage->getQuery()->accessCheck(FALSE)
      ->condition('uid', 0, '>')->condition('status', 1)->condition('access', 0)
      ->count()->execute(),
  ];
  $active = array_sum(array_column($engagement, 'value'));
  // Part des comptes actifs connectés au cours des 30 derniers jours.
  $recent = $active ? (int) round(($engagement[0]['value'] + $engagement[1]['value']) * 100 / $active) : 0;

  // 3. Profils complétés : part des comptes actifs ayant rempli chaque champ.
  $fields = [
    'user_picture' => 'Photo',
    'field_job' => 'Fonction',
    'field_societe' => 'Société',
    'field_phonenumber' => 'Tél.',
    'field_linkedin' => 'LinkedIn',
    'field_sur_moi' => 'À propos',
  ];
  $definitions = \Drupal::service('entity_field.manager')->getFieldStorageDefinitions('user');
  $profile = [];
  foreach ($fields as $field => $label) {
    if (!isset($definitions[$field])) {
      continue;
    }
    $filled = (int) $user_storage->getQuery()->accessCheck(FALSE)
      ->condition('uid', 0, '>')->condition('status', 1)
      ->exists($field)
      ->count()->execute();
    $profile[] = ['label' => $label, 'value' => $active ? (int) round($filled * 100 / $active) : 0];
  }
  usort($profile, fn($a, $b) => $b['value'] <=> $a['value']);

  return [
    '#theme' => 'stats_dashboard',
    '#recent' => $recent,
    '#engagement' => $engagement,
    '#attached' => [
      'library' => ['statistiques_membres/charts'],
      'drupalSettings' => [
        'statistiquesMembres' => [
          'months' => $months,
          'signups' => $signups,
          'cumulative' => $cumulative,
          'engagement' => $engagement,
          'profile' => $profile,
        ],
      ],
    ],
    // Les tranches « cette semaine / ce mois » dépendent de l'heure.
    '#cache' => [
      'tags' => ['user_list'],
      'max-age' => 3600,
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
