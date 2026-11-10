<?php

namespace Drupal\wp_members_sync\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\wp_members_sync\Service\WpSyncService;
use Drupal\node\Entity\Node;

class WpSyncMemberForm extends FormBase {

  protected WpSyncService $syncService;

  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->syncService = $container->get('wp_members_sync.service');
    return $instance;
  }

  public function getFormId() {
    return 'wp_members_sync_member_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

    $nids = \Drupal::entityQuery('node')
      ->condition('type', 'member')
      ->condition('status', 1)
      ->accessCheck(FALSE)
      ->sort('title')
      ->execute();

    $options = [];

    if (!empty($nids)) {
      $nodes = Node::loadMultiple($nids);

      foreach ($nodes as $node) {
        $options[$node->id()] = $node->label();
      }
    }

    $form['member'] = [
      '#type' => 'select',
      '#title' => $this->t('Choisir un membre'),
      '#options' => $options,
      '#required' => TRUE,
      '#empty_option' => $this->t('- Sélectionner un membre -'),
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Synchroniser le membre'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {

    $node_id = $form_state->getValue('member');
    $node = Node::load($node_id);

    if (!$node || !$node->hasField('field_id_membre_wp')) {
      $this->messenger()->addError($this->t('Impossible de récupérer le membre.'));
      return;
    }

    $wp_id = $node->get('field_id_membre_wp')->value;

    if (!$wp_id) {
      $this->messenger()->addError($this->t('Ce membre ne possède pas d’ID WordPress.'));
      return;
    }

    try {

      $stats = $this->syncService->syncOneMember($wp_id);

      $this->messenger()->addStatus($this->t(
        'Synchronisation terminée : @i inséré, @u mis à jour.',
        [
          '@i' => $stats['inserted'],
          '@u' => $stats['updated'],
        ]
      ));

    } catch (\Exception $e) {

      $this->logger('wp_members_sync')->error('Erreur sync membre : @msg', [
        '@msg' => $e->getMessage()
      ]);

      $this->messenger()->addError($this->t('Erreur pendant la synchronisation.'));
    }
  }
}