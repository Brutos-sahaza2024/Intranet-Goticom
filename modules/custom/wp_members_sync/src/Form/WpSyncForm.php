<?php

namespace Drupal\wp_members_sync\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\wp_members_sync\Service\WpSyncService;

class WpSyncForm extends FormBase
{

  protected WpSyncService $syncService;

  public static function create(ContainerInterface $container)
  {
    $instance = parent::create($container);
    $instance->syncService = $container->get('wp_members_sync.service');
    return $instance;
  }

  public function getFormId()
  {
    return 'wp_members_sync_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state)
  {
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Lancer la synchronisation'),
      '#button_type' => 'primary'
    ];

    return $form;
  }


  public function submitForm(array &$form, FormStateInterface $form_state)
  {
    try {
      $stats = $this->syncService->sync();
      $this->messenger()->addStatus($this->t(
        'Synchronisation terminée : @total éléments dans l’API, @i insérés, @u déjà inséré, @s ignorés.',
        [
          '@total' => $stats['total_api'],
          '@i' => $stats['inserted'],
          '@u' => $stats['updated'],
          '@s' => $stats['skipped'],
        ]
      ));
    } catch (\Exception $e) {
      $this->logger('wp_members_sync')->error('Erreur : @msg', ['@msg' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Erreur pendant la synchronisation.'));
    }
  }
}
